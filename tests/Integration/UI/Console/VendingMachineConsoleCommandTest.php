<?php

declare(strict_types=1);

namespace Tests\Integration\UI\Console;

use App\Application\BuyProduct\BuyProductHandler;
use App\Application\InsertCoin\InsertCoinHandler;
use App\Application\RestockMachine\RestockMachineHandler;
use App\Application\ReturnCoins\ReturnCoinsHandler;
use App\Domain\ValueObject\CoinStock;
use App\Domain\ValueObject\ProductStock;
use App\Domain\VendingMachine;
use App\Infrastructure\Persistence\InMemoryVendingMachineRepository;
use App\UI\Console\VendingMachineConsoleCommand;
use PHPUnit\Framework\Attributes\DataProvider;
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

    #[DataProvider('purchases')]
    public function test_it_answers_a_purchase_when_the_machine_is_stocked(string $actions, string $answers): void
    {
        $vendingMachine = VendingMachine::stockedWith(
            new ProductStock(['WATER' => 1, 'JUICE' => 1, 'SODA' => 1]),
            new CoinStock(['0.25' => 1, '0.10' => 1]),
        );

        self::assertSame($answers, $this->answersOf($vendingMachine, $actions));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function purchases(): iterable
    {
        yield 'the exact price of a soda' => ['1, 0.25, 0.25, GET-SODA', "-> SODA\n"];
        yield 'the exact price of a juice' => ['1, GET-JUICE', "-> JUICE\n"];
        yield 'more than the price of a water' => ['1, GET-WATER', "-> WATER, 0.25, 0.10\n"];
        yield 'not enough money' => ['1, GET-SODA, RETURN-COIN', "-> NOT ENOUGH MONEY\n-> 1\n"];
        yield 'no exact change' => ['1, 0.05, GET-JUICE, RETURN-COIN', "-> NO EXACT CHANGE\n-> 1, 0.05\n"];
        yield 'a product the machine does not sell' => ['1, GET-TEA, RETURN-COIN', "-> UNKNOWN ACTION\n-> 1\n"];
    }

    #[DataProvider('restocks')]
    public function test_it_answers_a_restock(string $actions, string $answers): void
    {
        self::assertSame($answers, $this->answersTo($actions));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function restocks(): iterable
    {
        yield 'a correct restock, with several spaces between the quantities' => ['SERVICE  WATER=1   0.25=1 0.10=1, 1, GET-WATER', "-> WATER, 0.25, 0.10\n"];
        yield 'no quantities' => ['SERVICE', "-> SERVICE NOT VALID\n"];
        yield 'no quantities, with inserted money' => ['1, SERVICE, RETURN-COIN', "-> RETURN COINS FIRST\n-> 1\n"];
        yield 'a quantity that is not valid, with inserted money' => ['1, SERVICE WATER=x', "-> RETURN COINS FIRST\n"];
        yield 'an action that only starts like SERVICE' => ['SERVICES WATER=1', "-> UNKNOWN ACTION\n"];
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
            "Vending machine. Actions: 0.05, 0.10, 0.25, 1, GET-WATER, GET-JUICE, GET-SODA, RETURN-COIN, SERVICE NAME=QUANTITY. Press Ctrl+D to leave.\n> -> 0.10\n> ",
            $answers,
        );
    }

    private function answersTo(string ...$lines): string
    {
        return $this->answersOf(VendingMachine::empty(), ...$lines);
    }

    private function answersOf(VendingMachine $vendingMachine, string ...$lines): string
    {
        $vendingMachines = new InMemoryVendingMachineRepository();
        $vendingMachines->save($vendingMachine);
        $console = new CommandTester(new VendingMachineConsoleCommand(
            new InsertCoinHandler($vendingMachines),
            new ReturnCoinsHandler($vendingMachines),
            new BuyProductHandler($vendingMachines),
            new RestockMachineHandler($vendingMachines),
        ));
        $console->setInputs(array_values($lines));
        $console->execute([]);

        return $console->getDisplay(true);
    }
}
