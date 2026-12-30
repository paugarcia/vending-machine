<?php

declare(strict_types=1);

namespace App\UI\Console;

use App\Application\Command\BuyProduct\BuyProductCommand;
use App\Application\Command\BuyProduct\BuyProductHandler;
use App\Application\Command\InsertCoin\InsertCoinCommand;
use App\Application\Command\InsertCoin\InsertCoinHandler;
use App\Application\Command\RestockMachine\RestockMachineCommand;
use App\Application\Command\RestockMachine\RestockMachineHandler;
use App\Application\Command\ReturnCoins\ReturnCoinsCommand;
use App\Application\Command\ReturnCoins\ReturnCoinsHandler;
use App\Application\Query\ShowProducts\ProductResponse;
use App\Application\Query\ShowProducts\ShowProductsHandler;
use App\Application\Query\ShowProducts\ShowProductsQuery;
use App\Application\Query\ShowStock\ShowStockHandler;
use App\Application\Query\ShowStock\ShowStockQuery;
use DomainException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\StreamableInputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'vending-machine', description: 'Starts a session with the vending machine')]
final class VendingMachineConsoleCommand extends Command
{
    private const string WELCOME = <<<'TEXT'

          <options=bold>VENDING MACHINE</>

          <options=bold>Customer</>
            <fg=cyan>0.05, 0.10, 0.25, 1</>             Insert a coin of that value
            <fg=cyan>PRODUCTS</>                        See the prices and what is sold out
            <fg=cyan>GET-WATER, GET-JUICE, GET-SODA</>  Buy a product and collect your change
            <fg=cyan>RETURN-COIN</>                     Get back the coins you inserted

          <options=bold>Technician</>
            <fg=cyan>SERVICE NAME=QUANTITY</>           Replace the units of a product or the coins of a value,
                                            such as SERVICE WATER=10 0.25=20
            <fg=cyan>STOCK</>                           See how many units and coins are left

          Separate several actions with commas, such as 1, GET-WATER. Press Ctrl+D to leave.

        TEXT;
    private const string PROMPT = '<fg=cyan>></> ';
    private const string SUCCESS_STYLE = 'fg=green';
    private const string ERROR_STYLE = 'fg=red';
    private const string WARNING_STYLE = 'fg=yellow';
    private const string TITLE_STYLE = 'options=bold';
    private const string NAME_AND_QUANTITY = '/^([^=]+)=0*([0-9]+)$/D';
    private const string RESTOCK_NOT_VALID = 'SERVICE NOT VALID';

    public function __construct(
        private readonly InsertCoinHandler $insertCoin,
        private readonly ReturnCoinsHandler $returnCoins,
        private readonly BuyProductHandler $buyProduct,
        private readonly RestockMachineHandler $restockMachine,
        private readonly ShowProductsHandler $showProducts,
        private readonly ShowStockHandler $showStock,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $stream = ($input instanceof StreamableInputInterface ? $input->getStream() : null) ?? STDIN;
        $isSomeoneTyping = stream_isatty($stream);

        if ($isSomeoneTyping) {
            $output->writeln(self::WELCOME);
            $output->write(self::PROMPT);
        }

        while (($line = fgets($stream)) !== false) {
            $answers = array_merge(...array_map($this->linesAnswering(...), $this->actionsIn($line)));

            foreach ($answers as $answer) {
                $output->writeln("-> {$answer}");
            }

            if ($isSomeoneTyping && $answers !== []) {
                $output->writeln('');
            }

            if ($isSomeoneTyping) {
                $output->write(self::PROMPT);
            }
        }

        if ($isSomeoneTyping) {
            $output->writeln('');
        }

        return Command::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function actionsIn(string $line): array
    {
        $actions = [];

        foreach (array_map(trim(...), explode(',', $line)) as $action) {
            if ($action === '') {
                continue;
            }

            $previousAction = array_last($actions) ?? '';

            if ($this->isRestock($previousAction) && $this->isMoreQuantities($action)) {
                array_pop($actions);
                $action = "{$previousAction} {$action}";
            }

            $actions[] = $action;
        }

        return $actions;
    }

    private function isRestock(string $action): bool
    {
        return $action === 'SERVICE' || str_starts_with($action, 'SERVICE ');
    }

    private function isMoreQuantities(string $action): bool
    {
        return str_contains($action, '=') && !$this->isRestock($action);
    }

    /**
     * @return list<string>
     */
    private function linesAnswering(string $action): array
    {
        try {
            return match (true) {
                is_numeric($action) => $this->insertCoin($action),
                $action === 'RETURN-COIN' => $this->returnCoins(),
                $action === 'PRODUCTS' => $this->showProducts(),
                str_starts_with($action, 'GET-') => $this->buyProduct(substr($action, strlen('GET-'))),
                $action === 'SERVICE' => $this->restockMachine(''),
                str_starts_with($action, 'SERVICE ') => $this->restockMachine(substr($action, strlen('SERVICE '))),
                $action === 'STOCK' => $this->showStock(),
                default => [$this->styled('UNKNOWN ACTION', self::ERROR_STYLE)],
            };
        } catch (DomainException $exception) {
            return [$this->styled($exception->getMessage(), self::ERROR_STYLE)];
        }
    }

    private function styled(string $text, string $style): string
    {
        return "<{$style}>" . OutputFormatter::escape($text) . '</>';
    }

    /**
     * @return list<string>
     */
    private function insertCoin(string $coin): array
    {
        ($this->insertCoin)(new InsertCoinCommand($coin));

        return [];
    }

    /**
     * @return list<string>
     */
    private function returnCoins(): array
    {
        return [$this->styled(implode(', ', ($this->returnCoins)(new ReturnCoinsCommand())), self::SUCCESS_STYLE)];
    }

    /**
     * @return list<string>
     */
    private function buyProduct(string $product): array
    {
        $purchase = ($this->buyProduct)(new BuyProductCommand($product));

        return [$this->styled(implode(', ', [$purchase->product, ...$purchase->change]), self::SUCCESS_STYLE)];
    }

    /**
     * @return list<string>
     */
    private function showProducts(): array
    {
        return array_map(
            fn(ProductResponse $product): string => sprintf('%s %.2F', $product->name, $product->priceInCents / 100)
                . ($product->isSoldOut ? ' ' . $this->styled('(SOLD OUT)', self::WARNING_STYLE) : ''),
            ($this->showProducts)(new ShowProductsQuery()),
        );
    }

    /**
     * @return list<string>
     */
    private function restockMachine(string $textAfterService): array
    {
        $quantities = $this->quantitiesIn($textAfterService);

        if ($quantities === null) {
            return [$this->styled(self::RESTOCK_NOT_VALID, self::ERROR_STYLE)];
        }

        $coins = array_filter($quantities, is_numeric(...), ARRAY_FILTER_USE_KEY);
        $units = array_diff_key($quantities, $coins);
        ($this->restockMachine)(new RestockMachineCommand($units, $coins));

        return [];
    }

    /**
     * @return list<string>
     */
    private function showStock(): array
    {
        $stock = ($this->showStock)(new ShowStockQuery());

        return [
            $this->styled('PRODUCTS:', self::TITLE_STYLE),
            ...$this->linesShowing($stock->units),
            $this->styled('COINS:', self::TITLE_STYLE),
            ...$this->linesShowing($stock->coins),
        ];
    }

    /**
     * @param array<array-key, int> $quantities
     *
     * @return list<string>
     */
    private function linesShowing(array $quantities): array
    {
        $lines = [];

        foreach ($quantities as $name => $quantity) {
            $lines[] = "{$name}={$quantity}";
        }

        return $lines;
    }

    /**
     * @return array<array-key, int>|null
     */
    private function quantitiesIn(string $text): ?array
    {
        $quantities = [];

        foreach (preg_split('/ /', $text, flags: PREG_SPLIT_NO_EMPTY) ?: [] as $writtenQuantity) {
            if (preg_match(self::NAME_AND_QUANTITY, $writtenQuantity, $matches) !== 1) {
                return null;
            }

            [, $name, $digits] = $matches;
            $quantity = filter_var($digits, FILTER_VALIDATE_INT);

            if ($quantity === false || isset($quantities[$name])) {
                return null;
            }

            $quantities[$name] = $quantity;
        }

        return $quantities;
    }
}
