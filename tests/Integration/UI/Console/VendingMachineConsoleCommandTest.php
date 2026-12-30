<?php

declare(strict_types=1);

namespace Tests\Integration\UI\Console;

use App\Application\Command\BuyProduct\BuyProductHandler;
use App\Application\Command\InsertCoin\InsertCoinHandler;
use App\Application\Command\RestockMachine\RestockMachineHandler;
use App\Application\Command\ReturnCoins\ReturnCoinsHandler;
use App\Application\Query\ShowProducts\ShowProductsHandler;
use App\Application\Query\ShowStock\ShowStockHandler;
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

    public function test_it_reads_two_actions_when_a_coin_is_written_with_a_decimal_comma(): void
    {
        self::assertSame("-> COIN NOT ACCEPTED\n-> 1\n", $this->answersTo('1,00', 'RETURN-COIN'));
    }

    public function test_it_goes_on_with_the_next_action_when_one_is_unknown(): void
    {
        self::assertSame("-> UNKNOWN ACTION\n-> 0.10\n", $this->answersTo('0.10, DANCE, RETURN-COIN'));
    }

    #[DataProvider('purchases')]
    public function test_it_answers_a_purchase_when_the_machine_is_stocked(string $actions, string $answers): void
    {
        $vendingMachine = VendingMachine::empty();
        $vendingMachine->restock(['WATER' => 1, 'JUICE' => 1, 'SODA' => 1], ['0.25' => 1, '0.10' => 1]);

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
        yield 'a product the machine does not sell' => ['1, GET-TEA, RETURN-COIN', "-> PRODUCT NOT FOUND\n-> 1\n"];
        yield 'a product written in lowercase' => ['GET-water', "-> PRODUCT NOT FOUND\n"];
        yield 'no product name' => ['GET-', "-> PRODUCT NOT FOUND\n"];
        yield 'no hyphen and no product name' => ['GET', "-> UNKNOWN ACTION\n"];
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
        yield 'commas between the quantities' => ['SERVICE WATER=1, 0.25=1 0.10=1, 1, GET-WATER', "-> WATER, 0.25, 0.10\n"];
        yield 'a comma before the first quantity' => ['SERVICE, JUICE=1, 1, GET-JUICE', "-> JUICE\n"];
        yield 'a quantity that is not valid after a comma' => ['SERVICE JUICE=1, WATER=x, 1, GET-JUICE', "-> SERVICE NOT VALID\n-> PRODUCT SOLD OUT\n"];
        yield 'another restock after a comma' => ['SERVICE JUICE=0, SERVICE JUICE=1, 1, GET-JUICE', "-> JUICE\n"];
        yield 'a quantity after a comma without a restock before' => ['1, WATER=1, RETURN-COIN', "-> UNKNOWN ACTION\n-> 1\n"];
        yield 'no quantities' => ['SERVICE', "-> SERVICE NOT VALID\n"];
        yield 'no quantities, with inserted money' => ['1, SERVICE, RETURN-COIN', "-> RETURN COINS FIRST\n-> 1\n"];
        yield 'a badly written quantity, with inserted money' => ['1, SERVICE WATER=x, RETURN-COIN', "-> SERVICE NOT VALID\n-> 1\n"];
        yield 'two equals signs, with inserted money' => ['1, SERVICE WATER=5=5, RETURN-COIN', "-> SERVICE NOT VALID\n-> 1\n"];
        yield 'an unknown product, with inserted money' => ['1, SERVICE TEA=5, RETURN-COIN', "-> RETURN COINS FIRST\n-> 1\n"];
        yield 'coins of one' => ['SERVICE JUICE=1 1=5, 1, GET-JUICE', "-> JUICE\n"];
        yield 'a quantity with zeros in front' => ['SERVICE JUICE=0001, 1, GET-JUICE', "-> JUICE\n"];
        yield 'an action that only starts like SERVICE' => ['SERVICES WATER=1', "-> UNKNOWN ACTION\n"];
    }

    #[DataProvider('badlyWrittenQuantities')]
    public function test_it_sets_no_quantity_when_one_is_badly_written(string $quantity): void
    {
        self::assertSame(
            "-> SERVICE NOT VALID\n-> PRODUCT SOLD OUT\n",
            $this->answersTo("SERVICE JUICE=1 0.25=1 {$quantity}", '1, GET-JUICE'),
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badlyWrittenQuantities(): iterable
    {
        yield 'a repeated product' => ['JUICE=2'];
        yield 'a repeated coin' => ['0.25=1'];
        yield 'a repeated coin of one' => ['1=5 1=5'];
        yield 'a negative quantity' => ['WATER=-1'];
        yield 'a quantity with a plus sign' => ['WATER=+10'];
        yield 'a quantity with decimals' => ['WATER=2.5'];
        yield 'a whole quantity written with decimals' => ['WATER=10.0'];
        yield 'a quantity too large for an integer' => ['WATER=99999999999999999999'];
        yield 'a quantity too large even for a float' => ['WATER=' . str_repeat('9', 400)];
        yield 'a quantity that is not a number' => ['WATER=x'];
        yield 'a name without a quantity' => ['WATER='];
        yield 'a quantity without a name' => ['=10'];
        yield 'no equals sign' => ['WATER'];
    }

    public function test_it_shows_each_product_in_its_own_line(): void
    {
        self::assertSame(
            "-> WATER 0.65\n-> JUICE 1.00\n-> SODA 1.50 (SOLD OUT)\n",
            $this->answersTo('SERVICE WATER=1 JUICE=1, PRODUCTS'),
        );
    }

    public function test_it_keeps_the_inserted_money_when_it_shows_the_products(): void
    {
        self::assertSame(
            "-> WATER 0.65\n-> JUICE 1.00\n-> SODA 1.50\n-> 1, 0.25\n",
            $this->answersTo('SERVICE WATER=1 JUICE=1 SODA=1', '1, 0.25, PRODUCTS, RETURN-COIN'),
        );
    }

    public function test_it_shows_the_same_stock_when_it_is_asked_twice(): void
    {
        $stock = "-> PRODUCTS:\n-> WATER=10\n-> JUICE=0\n-> SODA=0\n-> COINS:\n-> 0.05=0\n-> 0.10=0\n-> 0.25=0\n-> 1=0\n";

        self::assertSame($stock . $stock, $this->answersTo('SERVICE WATER=10, STOCK, STOCK'));
    }

    public function test_it_shows_the_stock_only_when_the_coins_are_returned(): void
    {
        self::assertSame(
            "-> RETURN COINS FIRST\n-> 1\n-> PRODUCTS:\n-> WATER=0\n-> JUICE=0\n-> SODA=0\n-> COINS:\n-> 0.05=0\n-> 0.10=0\n-> 0.25=0\n-> 1=0\n",
            $this->answersTo('1, STOCK, RETURN-COIN, STOCK'),
        );
    }

    public function test_it_welcomes_the_customer_and_separates_the_answers_when_someone_is_typing(): void
    {
        $console = dirname(__DIR__, 4) . '/bin/console';
        $process = proc_open(['php', $console, 'vending-machine'], [['pty'], ['pipe', 'w']], $pipes);
        self::assertIsResource($process);
        $endOfInput = "\x04";

        fwrite($pipes[0], "0.10\nRETURN-COIN\n{$endOfInput}");
        $answers = stream_get_contents($pipes[1]);
        proc_close($process);

        self::assertSame(
            <<<'TEXT'

                  VENDING MACHINE

                  Customer
                    0.05, 0.10, 0.25, 1             Insert a coin of that value
                    PRODUCTS                        See the prices and what is sold out
                    GET-WATER, GET-JUICE, GET-SODA  Buy a product and collect your change
                    RETURN-COIN                     Get back the coins you inserted

                  Technician
                    SERVICE NAME=QUANTITY           Replace the units of a product or the coins of a value,
                                                    such as SERVICE WATER=10 0.25=20
                    STOCK                           See how many units and coins are left

                  Separate several actions with commas, such as 1, GET-WATER. Press Ctrl+D to leave.

                > > -> 0.10

                > 

                TEXT,
            $answers,
        );
    }

    #[DataProvider('colouredAnswers')]
    public function test_it_colours_the_answers_when_the_terminal_supports_it(string $actions, string $answers): void
    {
        $console = $this->consoleOf(VendingMachine::empty());
        $console->setInputs([$actions]);
        $console->execute([], ['decorated' => true]);

        self::assertSame($answers, $console->getDisplay(true));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function colouredAnswers(): iterable
    {
        yield 'a purchase in green' => ['SERVICE JUICE=1, 1, GET-JUICE', "-> \e[32mJUICE\e[39m\n"];
        yield 'returned coins in green' => ['1, RETURN-COIN', "-> \e[32m1\e[39m\n"];
        yield 'a broken rule in red' => ['GET-TEA', "-> \e[31mPRODUCT NOT FOUND\e[39m\n"];
        yield 'an unknown action in red' => ['DANCE', "-> \e[31mUNKNOWN ACTION\e[39m\n"];
        yield 'a restock that is not valid in red' => ['SERVICE', "-> \e[31mSERVICE NOT VALID\e[39m\n"];
        yield 'only the sold out mark in yellow' => [
            'SERVICE WATER=1 JUICE=1, PRODUCTS',
            "-> WATER 0.65\n-> JUICE 1.00\n-> SODA 1.50 \e[33m(SOLD OUT)\e[39m\n",
        ];
        yield 'the titles of the stock in bold' => [
            'STOCK',
            "-> \e[1mPRODUCTS:\e[22m\n-> WATER=0\n-> JUICE=0\n-> SODA=0\n-> \e[1mCOINS:\e[22m\n-> 0.05=0\n-> 0.10=0\n-> 0.25=0\n-> 1=0\n",
        ];
    }

    private function answersTo(string ...$lines): string
    {
        return $this->answersOf(VendingMachine::empty(), ...$lines);
    }

    private function answersOf(VendingMachine $vendingMachine, string ...$lines): string
    {
        $console = $this->consoleOf($vendingMachine);
        $console->setInputs(array_values($lines));
        $console->execute([]);

        return $console->getDisplay(true);
    }

    private function consoleOf(VendingMachine $vendingMachine): CommandTester
    {
        $vendingMachines = new InMemoryVendingMachineRepository();
        $vendingMachines->save($vendingMachine);

        return new CommandTester(new VendingMachineConsoleCommand(
            new InsertCoinHandler($vendingMachines),
            new ReturnCoinsHandler($vendingMachines),
            new BuyProductHandler($vendingMachines),
            new RestockMachineHandler($vendingMachines),
            new ShowProductsHandler($vendingMachines),
            new ShowStockHandler($vendingMachines),
        ));
    }
}
