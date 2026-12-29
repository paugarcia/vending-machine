<?php

declare(strict_types=1);

namespace Tests\Unit\Application\ShowProducts;

use App\Application\ShowProducts\ShowProductsCommand;
use App\Application\ShowProducts\ShowProductsHandler;
use App\Domain\ValueObject\Coin;
use App\Domain\ValueObject\Product;
use App\Domain\VendingMachine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Application\CopyingVendingMachineRepository;

final class ShowProductsHandlerTest extends TestCase
{
    /**
     * @param list<string> $quantities
     * @param array{bool, bool, bool} $soldOut
     */
    #[DataProvider('stocks')]
    public function test_it_shows_the_price_of_each_product_and_whether_it_is_sold_out(array $quantities, array $soldOut): void
    {
        $vendingMachine = VendingMachine::empty();
        $vendingMachine->restock($quantities);

        self::assertSame([
            ['name' => 'WATER', 'priceInCents' => 65, 'isSoldOut' => $soldOut[0]],
            ['name' => 'JUICE', 'priceInCents' => 100, 'isSoldOut' => $soldOut[1]],
            ['name' => 'SODA', 'priceInCents' => 150, 'isSoldOut' => $soldOut[2]],
        ], $this->productsOf($vendingMachine));
    }

    /**
     * @return iterable<string, array{list<string>, array{bool, bool, bool}}>
     */
    public static function stocks(): iterable
    {
        yield 'units of every product' => [['WATER=1', 'JUICE=5', 'SODA=999'], [false, false, false]];
        yield 'no units of soda' => [['SODA=0', 'JUICE=5', 'WATER=5'], [false, false, true]];
    }

    public function test_it_shows_every_product_as_sold_out_when_the_machine_has_just_started(): void
    {
        $products = $this->productsOf(VendingMachine::empty());

        self::assertSame([true, true, true], array_column($products, 'isSoldOut'));
    }

    public function test_it_shows_a_product_as_sold_out_when_its_last_unit_is_sold(): void
    {
        $vendingMachine = VendingMachine::empty();
        $vendingMachine->restock(['WATER=1', 'JUICE=1', 'SODA=1']);
        $vendingMachine->insertCoin(Coin::One);
        $vendingMachine->sell(Product::Juice);

        self::assertSame([false, true, false], array_column($this->productsOf($vendingMachine), 'isSoldOut'));
    }

    /**
     * @return list<array{name: string, priceInCents: int, isSoldOut: bool}>
     */
    private function productsOf(VendingMachine $vendingMachine): array
    {
        return new ShowProductsHandler(new CopyingVendingMachineRepository($vendingMachine))(new ShowProductsCommand());
    }
}
