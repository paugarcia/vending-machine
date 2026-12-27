<?php

declare(strict_types=1);

namespace Tests\Integration\UI\Console;

use App\Application\InsertCoin\InsertCoinHandler;
use App\Application\ReturnCoins\ReturnCoinsHandler;
use App\Infrastructure\Persistence\InMemoryVendingMachineRepository;
use App\UI\Console\VendingMachineConsoleCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class VendingMachineConsoleCommandTest extends TestCase
{
    public function test_it_answers_nothing_when_a_coin_is_accepted(): void
    {
        self::assertSame('', $this->answersTo('0.05', '1, 0.25, 0.10'));
    }

    public function test_it_remembers_the_coins_between_lines(): void
    {
        self::assertSame("-> 1, 0.25\n", $this->answersTo('1', '0.25', 'RETURN-COIN'));
    }

    public function test_it_ignores_spaces_and_empty_actions(): void
    {
        self::assertSame("-> 0.10\n", $this->answersTo('', '  0.10 ,, RETURN-COIN  '));
    }

    public function test_it_goes_on_with_the_next_action_when_one_is_unknown(): void
    {
        self::assertSame("-> UNKNOWN ACTION\n-> 0.10\n", $this->answersTo('0.10, DANCE, RETURN-COIN'));
    }

    public function test_it_welcomes_the_customer_and_shows_a_prompt_when_someone_is_typing(): void
    {
        $console = dirname(__DIR__, 4) . '/bin/console';
        $process = proc_open(['php', $console, 'vending-machine', '--env=test'], [['pty'], ['pipe', 'w']], $pipes);
        self::assertIsResource($process);
        $endOfInput = "\x04";

        fwrite($pipes[0], "0.10, RETURN-COIN\n{$endOfInput}");
        $answers = stream_get_contents($pipes[1]);
        proc_close($process);

        self::assertSame(
            "Vending machine. Actions: 0.05, 0.10, 0.25, 1, RETURN-COIN. Press Ctrl+C to leave.\n> -> 0.10\n> ",
            $answers,
        );
    }

    private function answersTo(string ...$lines): string
    {
        $vendingMachines = new InMemoryVendingMachineRepository();
        $console = new CommandTester(new VendingMachineConsoleCommand(
            new InsertCoinHandler($vendingMachines),
            new ReturnCoinsHandler($vendingMachines),
        ));
        $console->setInputs(array_values($lines));
        $console->execute([]);

        return $console->getDisplay(true);
    }
}
