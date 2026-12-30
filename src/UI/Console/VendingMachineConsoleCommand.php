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
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\StreamableInputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'vending-machine', description: 'Starts a session with the vending machine')]
final class VendingMachineConsoleCommand extends Command
{
    private const string WELCOME = 'Vending machine. Actions: 0.05, 0.10, 0.25, 1, PRODUCTS, GET-WATER, GET-JUICE, GET-SODA, RETURN-COIN, SERVICE NAME=QUANTITY, STOCK. Press Ctrl+D to leave.';
    private const string PROMPT = '> ';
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
            foreach ($this->actionsIn($line) as $action) {
                foreach ($this->linesAnswering($action) as $answer) {
                    $output->writeln("-> {$answer}", OutputInterface::OUTPUT_RAW);
                }
            }

            if ($isSomeoneTyping) {
                $output->write(self::PROMPT);
            }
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
                default => ['UNKNOWN ACTION'],
            };
        } catch (DomainException $exception) {
            return [$exception->getMessage()];
        }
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
        return [implode(', ', ($this->returnCoins)(new ReturnCoinsCommand()))];
    }

    /**
     * @return list<string>
     */
    private function buyProduct(string $product): array
    {
        $purchase = ($this->buyProduct)(new BuyProductCommand($product));

        return [implode(', ', [$purchase->product, ...$purchase->change])];
    }

    /**
     * @return list<string>
     */
    private function showProducts(): array
    {
        return array_map(
            static fn(ProductResponse $product): string => sprintf('%s %.2F', $product->name, $product->priceInCents / 100)
                . ($product->isSoldOut ? ' (SOLD OUT)' : ''),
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
            return [self::RESTOCK_NOT_VALID];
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

        return ['PRODUCTS:', ...$this->linesShowing($stock->units), 'COINS:', ...$this->linesShowing($stock->coins)];
    }

    /**
     * @param array<array-key, int> $quantities
     *
     * @return list<string>
     */
    private function linesShowing(array $quantities): array
    {
        return array_map(
            static fn(int|string $name, int $quantity): string => "{$name}={$quantity}",
            array_keys($quantities),
            array_values($quantities),
        );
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
