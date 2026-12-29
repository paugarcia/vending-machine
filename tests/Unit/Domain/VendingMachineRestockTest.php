<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Exception\CoinsNotReturnedException;
use App\Domain\Exception\NoExactChangeException;
use App\Domain\Exception\ProductSoldOutException;
use App\Domain\Exception\ServiceNotValidException;
use App\Domain\ValueObject\Coin;
use App\Domain\ValueObject\Product;
use App\Domain\VendingMachine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class VendingMachineRestockTest extends TestCase
{
    public function test_it_has_the_given_quantities_when_an_empty_machine_is_restocked(): void
    {
        $vendingMachine = $this->machineStockedWith(['WATER' => 10, 'JUICE' => 8, 'SODA' => 6], ['0.05' => 20, '0.10' => 15, '0.25' => 12, '1' => 2]);

        self::assertSame([10, 8, 6], $this->unitsIn($vendingMachine));
        self::assertSame([20, 15, 12, 2], $this->coinsIn($vendingMachine));
    }

    public function test_it_accepts_a_quantity_when_it_is_the_maximum_of_999(): void
    {
        $vendingMachine = $this->machineStockedWith(['WATER' => 999], ['0.25' => 999]);

        self::assertSame([999, 0, 0], $this->unitsIn($vendingMachine));
        self::assertSame([0, 0, 999, 0], $this->coinsIn($vendingMachine));
    }

    public function test_it_sells_and_gives_change_with_what_was_restocked(): void
    {
        $vendingMachine = $this->machineStockedWith(['WATER' => 10], ['0.10' => 20, '0.25' => 20]);
        $vendingMachine->insertCoin(Coin::One);

        self::assertSame([Coin::TwentyFiveCents, Coin::TenCents], $vendingMachine->sell(Product::Water));
    }

    /**
     * @param array{array<string, int>, array<array-key, int>} $before
     * @param array{array<string, int>, array<array-key, int>} $quantities
     * @param list<int> $expectedUnits
     * @param list<int> $expectedCoins
     */
    #[DataProvider('laterRestocks')]
    public function test_it_sets_only_the_mentioned_stock_when_it_is_restocked_again(array $before, array $quantities, array $expectedUnits, array $expectedCoins): void
    {
        $vendingMachine = $this->machineStockedWith(...$before);

        $vendingMachine->restock(...$quantities);

        self::assertSame($expectedUnits, $this->unitsIn($vendingMachine));
        self::assertSame($expectedCoins, $this->coinsIn($vendingMachine));
    }

    /**
     * @return iterable<string, array{array{array<string, int>, array<array-key, int>}, array{array<string, int>, array<array-key, int>}, list<int>, list<int>}>
     */
    public static function laterRestocks(): iterable
    {
        yield 'more units than there were' => [[['WATER' => 3], []], [['WATER' => 10], []], [10, 0, 0], [0, 0, 0, 0]];
        yield 'fewer units and no coins of a value' => [[['WATER' => 10], ['0.25' => 5]], [['WATER' => 4], ['0.25' => 0]], [4, 0, 0], [0, 0, 0, 0]];
        yield 'one product among everything' => [
            [['WATER' => 5, 'JUICE' => 5, 'SODA' => 5], ['0.05' => 10, '0.10' => 10, '0.25' => 10, '1' => 10]],
            [['WATER' => 8], []],
            [8, 5, 5],
            [10, 10, 10, 10],
        ];
        yield 'no coins of one' => [[[], ['1' => 7]], [[], ['1' => 0]], [0, 0, 0], [0, 0, 0, 0]];
    }

    /**
     * @param array<string, int> $units
     * @param array<array-key, int> $coins
     */
    #[DataProvider('restocksThatAreNotValid')]
    public function test_it_changes_nothing_when_the_restock_is_not_valid(array $units, array $coins): void
    {
        $vendingMachine = $this->machineStockedWith(['WATER' => 5], ['0.25' => 10]);

        try {
            $vendingMachine->restock($units, $coins);
            self::fail('The machine was restocked.');
        } catch (ServiceNotValidException) {
            self::assertSame([5, 0, 0], $this->unitsIn($vendingMachine));
            self::assertSame([0, 0, 10, 0], $this->coinsIn($vendingMachine));
        }
    }

    /**
     * @return iterable<string, array{array<string, int>, array<array-key, int>}>
     */
    public static function restocksThatAreNotValid(): iterable
    {
        yield 'no quantities' => [[], []];
        yield 'an unknown product after a correct one' => [['WATER' => 10, 'TEA' => 5], []];
        yield 'an unknown coin after a correct product and a correct coin' => [['WATER' => 10], ['0.25' => 20, '0.50' => 5]];
        yield 'an unknown coin' => [[], ['0.50' => 10]];
        yield 'a product in lowercase' => [['water' => 10], []];
        yield 'a coin written in another way' => [[], ['1.00' => 10]];
        yield 'a negative quantity' => [['WATER' => -1], []];
        yield 'a negative quantity of a coin' => [[], ['0.25' => -1]];
        yield 'a quantity over the maximum' => [['WATER' => 1000], []];
        yield 'a quantity of a coin over the maximum' => [[], ['0.25' => 1000]];
    }

    /**
     * @param array<string, int> $units
     */
    #[DataProvider('restocksWithInsertedMoney')]
    public function test_it_asks_for_the_coins_to_be_returned_first_when_there_is_inserted_money(array $units): void
    {
        $vendingMachine = $this->machineStockedWith(['WATER' => 5], []);
        $vendingMachine->insertCoin(Coin::One);
        $vendingMachine->insertCoin(Coin::TenCents);

        $this->assertAsksForTheCoinsToBeReturned($vendingMachine, $units, []);

        self::assertSame([5, 0, 0], $this->unitsIn($vendingMachine));
        self::assertSame([Coin::One, Coin::TenCents], $vendingMachine->returnCoins());
    }

    /**
     * @return iterable<string, array{array<string, int>}>
     */
    public static function restocksWithInsertedMoney(): iterable
    {
        yield 'a correct restock' => [['WATER' => 10]];
        yield 'no quantities' => [[]];
        yield 'an unknown product' => [['TEA' => 5]];
        yield 'a quantity over the maximum' => [['WATER' => 1000]];
    }

    public function test_it_can_be_restocked_when_the_coins_were_returned_after_a_product_was_sold_out(): void
    {
        $vendingMachine = VendingMachine::empty();
        $vendingMachine->insertCoin(Coin::One);

        try {
            $vendingMachine->sell(Product::Water);
            self::fail('The product was sold.');
        } catch (ProductSoldOutException) {
            self::assertSame([Coin::One], $vendingMachine->returnCoins());
        }

        $vendingMachine->restock(['WATER' => 10], ['0.10' => 20, '0.25' => 20]);
        $vendingMachine->insertCoin(Coin::One);

        self::assertSame([Coin::TwentyFiveCents, Coin::TenCents], $vendingMachine->sell(Product::Water));
    }

    public function test_it_cannot_be_restocked_when_a_rejected_purchase_leaves_money_inserted(): void
    {
        $vendingMachine = $this->machineStockedWith(['WATER' => 1], []);
        $vendingMachine->insertCoin(Coin::One);

        try {
            $vendingMachine->sell(Product::Water);
            self::fail('The product was sold.');
        } catch (NoExactChangeException) {
            $this->assertAsksForTheCoinsToBeReturned($vendingMachine, [], ['0.10' => 20, '0.25' => 20]);
        }

        self::assertSame([0, 0, 0, 0], $this->coinsIn($vendingMachine));
    }

    public function test_it_can_be_restocked_when_the_inserted_money_was_spent(): void
    {
        $vendingMachine = $this->machineStockedWith(['WATER' => 1], ['0.10' => 1, '0.25' => 1]);
        $vendingMachine->insertCoin(Coin::One);
        self::assertSame([Coin::TwentyFiveCents, Coin::TenCents], $vendingMachine->sell(Product::Water));

        $vendingMachine->restock(['WATER' => 10], []);

        self::assertSame([10, 0, 0], $this->unitsIn($vendingMachine));
    }

    public function test_it_can_be_restocked_when_the_inserted_money_was_returned(): void
    {
        $vendingMachine = VendingMachine::empty();
        $vendingMachine->insertCoin(Coin::One);
        $this->assertAsksForTheCoinsToBeReturned($vendingMachine, ['WATER' => 10], []);
        self::assertSame([Coin::One], $vendingMachine->returnCoins());

        $vendingMachine->restock(['WATER' => 10], []);

        self::assertSame([10, 0, 0], $this->unitsIn($vendingMachine));
    }

    /**
     * @param array<string, int> $units
     * @param array<array-key, int> $coins
     */
    private function assertAsksForTheCoinsToBeReturned(VendingMachine $vendingMachine, array $units, array $coins): void
    {
        try {
            $vendingMachine->restock($units, $coins);
        } catch (CoinsNotReturnedException) {
            return;
        }

        self::fail('The machine was restocked.');
    }

    /**
     * @param array<string, int> $units
     * @param array<array-key, int> $coins
     */
    private function machineStockedWith(array $units, array $coins): VendingMachine
    {
        $vendingMachine = VendingMachine::empty();
        $vendingMachine->restock($units, $coins);

        return $vendingMachine;
    }

    /**
     * @return list<int>
     */
    private function unitsIn(VendingMachine $vendingMachine): array
    {
        return array_map($vendingMachine->productStock->unitsOf(...), Product::cases());
    }

    /**
     * @return list<int>
     */
    private function coinsIn(VendingMachine $vendingMachine): array
    {
        return array_map($vendingMachine->coinStock->countOf(...), Coin::cases());
    }
}
