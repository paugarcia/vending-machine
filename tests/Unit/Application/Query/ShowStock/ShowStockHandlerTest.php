<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Query\ShowStock;

use App\Application\Query\ShowStock\ShowStockHandler;
use App\Application\Query\ShowStock\ShowStockQuery;
use App\Domain\Exception\CoinsNotReturnedException;
use App\Domain\Exception\NoExactChangeException;
use App\Domain\ValueObject\Coin;
use App\Domain\ValueObject\Product;
use App\Domain\VendingMachine;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Application\CopyingVendingMachineRepository;

final class ShowStockHandlerTest extends TestCase
{
    public function test_it_shows_everything_with_a_zero_when_the_machine_has_just_started(): void
    {
        $this->assertShows(
            ['WATER' => 0, 'JUICE' => 0, 'SODA' => 0],
            ['0.05' => 0, '0.10' => 0, '0.25' => 0, '1' => 0],
            VendingMachine::empty(),
        );
    }

    public function test_it_shows_the_stock_in_the_same_order_when_it_was_restocked_in_another(): void
    {
        $vendingMachine = $this->machineStockedWith(['JUICE' => 8, 'WATER' => 10], ['0.25' => 12, '0.10' => 15]);

        $this->assertShows(
            ['WATER' => 10, 'JUICE' => 8, 'SODA' => 0],
            ['0.05' => 0, '0.10' => 15, '0.25' => 12, '1' => 0],
            $vendingMachine,
        );
    }

    public function test_it_shows_what_is_left_when_a_product_was_sold(): void
    {
        $vendingMachine = $this->machineStockedWith(['WATER' => 10], ['0.10' => 15, '0.25' => 12]);
        $vendingMachine->insertCoin(Coin::One);
        $vendingMachine->sell(Product::Water);

        $this->assertShows(
            ['WATER' => 9, 'JUICE' => 0, 'SODA' => 0],
            ['0.05' => 0, '0.10' => 14, '0.25' => 11, '1' => 1],
            $vendingMachine,
        );
    }

    public function test_it_does_not_show_the_stock_when_there_is_inserted_money(): void
    {
        $vendingMachine = VendingMachine::empty();
        $vendingMachine->insertCoin(Coin::One);

        $this->expectException(CoinsNotReturnedException::class);

        $this->handlerFor($vendingMachine)(new ShowStockQuery());
    }

    public function test_it_shows_the_same_stock_when_a_rejected_purchase_was_returned(): void
    {
        $vendingMachine = $this->machineStockedWith(['WATER' => 1], []);
        $vendingMachine->insertCoin(Coin::One);

        try {
            $vendingMachine->sell(Product::Water);
            self::fail('The product was sold.');
        } catch (NoExactChangeException) {
            $vendingMachine->returnCoins();
        }

        $this->assertShows(
            ['WATER' => 1, 'JUICE' => 0, 'SODA' => 0],
            ['0.05' => 0, '0.10' => 0, '0.25' => 0, '1' => 0],
            $vendingMachine,
        );
    }

    /**
     * @param array<string, int> $units
     * @param array<array-key, int> $coins
     */
    private function assertShows(array $units, array $coins, VendingMachine $vendingMachine): void
    {
        $stock = $this->handlerFor($vendingMachine)(new ShowStockQuery());

        self::assertSame($units, $stock->units);
        self::assertSame($coins, $stock->coins);
    }

    private function handlerFor(VendingMachine $vendingMachine): ShowStockHandler
    {
        return new ShowStockHandler(new CopyingVendingMachineRepository($vendingMachine));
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
}
