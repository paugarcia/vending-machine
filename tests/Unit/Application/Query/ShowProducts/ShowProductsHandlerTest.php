<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Query\ShowProducts;

use App\Application\Query\ShowProducts\ProductResponse;
use App\Application\Query\ShowProducts\ShowProductsHandler;
use App\Application\Query\ShowProducts\ShowProductsQuery;
use App\Domain\ValueObject\Coin;
use App\Domain\ValueObject\Product;
use App\Domain\VendingMachine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Application\CopyingVendingMachineRepository;

final class ShowProductsHandlerTest extends TestCase
{
    /**
     * @param array<string, int> $units
     * @param array{bool, bool, bool} $soldOut
     */
    #[DataProvider('stocks')]
    public function test_it_shows_the_price_of_each_product_and_whether_it_is_sold_out(array $units, array $soldOut): void
    {
        $vendingMachine = VendingMachine::empty();
        $vendingMachine->restock($units, []);

        $products = $this->productsOf($vendingMachine);

        self::assertSame(['WATER', 'JUICE', 'SODA'], array_column($products, 'name'));
        self::assertSame([65, 100, 150], array_column($products, 'priceInCents'));
        self::assertSame($soldOut, array_column($products, 'isSoldOut'));
    }

    /**
     * @return iterable<string, array{array<string, int>, array{bool, bool, bool}}>
     */
    public static function stocks(): iterable
    {
        yield 'units of every product' => [['WATER' => 1, 'JUICE' => 5, 'SODA' => 999], [false, false, false]];
        yield 'no units of soda' => [['SODA' => 0, 'JUICE' => 5, 'WATER' => 5], [false, false, true]];
    }

    public function test_it_shows_every_product_as_sold_out_when_the_machine_has_just_started(): void
    {
        $products = $this->productsOf(VendingMachine::empty());

        self::assertSame([true, true, true], array_column($products, 'isSoldOut'));
    }

    public function test_it_shows_a_product_as_sold_out_when_its_last_unit_is_sold(): void
    {
        $vendingMachine = VendingMachine::empty();
        $vendingMachine->restock(['WATER' => 1, 'JUICE' => 1, 'SODA' => 1], []);
        $vendingMachine->insertCoin(Coin::One);
        $vendingMachine->sell(Product::Juice);

        self::assertSame([false, true, false], array_column($this->productsOf($vendingMachine), 'isSoldOut'));
    }

    /**
     * @return list<ProductResponse>
     */
    private function productsOf(VendingMachine $vendingMachine): array
    {
        return new ShowProductsHandler(new CopyingVendingMachineRepository($vendingMachine))(new ShowProductsQuery());
    }
}
