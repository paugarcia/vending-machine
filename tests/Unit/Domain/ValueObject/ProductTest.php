<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\ValueObject;

use App\Domain\Exception\ProductNotFoundException;
use App\Domain\ValueObject\Product;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProductTest extends TestCase
{
    #[DataProvider('soldProducts')]
    public function test_it_finds_a_product_when_the_machine_sells_it(string $value, Product $product): void
    {
        self::assertSame($product, Product::fromValue($value));
    }

    /**
     * @return iterable<string, array{string, Product}>
     */
    public static function soldProducts(): iterable
    {
        yield 'water' => ['WATER', Product::Water];
        yield 'juice' => ['JUICE', Product::Juice];
        yield 'soda' => ['SODA', Product::Soda];
    }

    #[DataProvider('otherProducts')]
    public function test_it_does_not_find_a_product_when_the_machine_does_not_sell_it(string $value): void
    {
        $this->expectException(ProductNotFoundException::class);

        Product::fromValue($value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function otherProducts(): iterable
    {
        yield 'tea' => ['TEA'];
        yield 'a sold product written in another way' => ['water'];
        yield 'no name' => [''];
    }
}
