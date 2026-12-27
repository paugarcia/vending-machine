<?php

declare(strict_types=1);

namespace App\UI\Console;

use App\Application\InsertCoin\InsertCoinCommand;
use App\Application\InsertCoin\InsertCoinHandler;
use App\Application\ReturnCoins\ReturnCoinsCommand;
use App\Application\ReturnCoins\ReturnCoinsHandler;
use DomainException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\StreamableInputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'vending-machine', description: 'Starts a session with the vending machine')]
final class VendingMachineConsoleCommand extends Command
{
    private const string WELCOME = 'Vending machine. Actions: 0.05, 0.10, 0.25, 1, RETURN-COIN. Press Ctrl+C to leave.';
    private const string PROMPT = '> ';

    public function __construct(
        private readonly InsertCoinHandler $insertCoin,
        private readonly ReturnCoinsHandler $returnCoins,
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
                $answer = $this->answerTo($action);

                if ($answer !== []) {
                    $output->writeln('-> ' . implode(', ', $answer), OutputInterface::OUTPUT_RAW);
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
        $actions = array_map(trim(...), explode(',', $line));

        return array_values(array_filter($actions, static fn(string $action): bool => $action !== ''));
    }

    /**
     * @return list<string>
     */
    private function answerTo(string $action): array
    {
        try {
            return match (true) {
                is_numeric($action) => $this->insertCoin($action),
                $action === 'RETURN-COIN' => ($this->returnCoins)(new ReturnCoinsCommand()),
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
}
