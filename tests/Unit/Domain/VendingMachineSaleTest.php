<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Exception\NoCoinInsertedException;
use App\Domain\Exception\NoExactChangeException;
use App\Domain\Exception\NotEnoughMoneyException;
use App\Domain\Exception\ProductSoldOutException;
use App\Domain\ValueObject\Coin;
use App\Domain\ValueObject\Product;
use App\Domain\VendingMachine;
use DomainException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class VendingMachineSaleTest extends TestCase
{
    private const array FIVE_UNITS_OF_EACH_PRODUCT = ['WATER' => 5, 'JUICE' => 5, 'SODA' => 5];
    private const array TEN_COINS_OF_EACH_CHANGE_VALUE = ['0.05' => 10, '0.10' => 10, '0.25' => 10];

    /**
     * @param list<Coin> $price
     */
    #[DataProvider('exactPrices')]
    public function test_it_gives_no_change_when_the_customer_pays_the_exact_price(Product $product, array $price): void
    {
        $vendingMachine = $this->machineWith([], ...$price);

        self::assertSame([], $vendingMachine->sell($product));
        self::assertSame(4, $vendingMachine->productStock->unitsOf($product));
    }

    /**
     * @param list<Coin> $price
     */
    #[DataProvider('exactPrices')]
    public function test_it_does_not_sell_when_the_last_coin_of_the_price_is_missing(Product $product, array $price): void
    {
        $vendingMachine = $this->machineWith(self::TEN_COINS_OF_EACH_CHANGE_VALUE, ...array_slice($price, 0, -1));

        $this->expectException(NotEnoughMoneyException::class);

        $vendingMachine->sell($product);
    }

    /**
     * @return iterable<string, array{Product, list<Coin>}>
     */
    public static function exactPrices(): iterable
    {
        yield 'water at 0.65' => [Product::Water, [Coin::TwentyFiveCents, Coin::TwentyFiveCents, Coin::TenCents, Coin::FiveCents]];
        yield 'juice at 1.00' => [Product::Juice, [Coin::TwentyFiveCents, Coin::TwentyFiveCents, Coin::TwentyFiveCents, Coin::TenCents, Coin::TenCents, Coin::FiveCents]];
        yield 'soda at 1.50' => [Product::Soda, [Coin::One, Coin::TwentyFiveCents, Coin::TenCents, Coin::TenCents, Coin::FiveCents]];
    }

    #[DataProvider('products')]
    public function test_it_sells_a_product_when_it_is_paid_with_only_the_smallest_coins(Product $product): void
    {
        $coins = Coin::cases();
        usort($coins, static fn(Coin $one, Coin $other): int => $one->cents() <=> $other->cents());
        $smallestCoin = $coins[0];
        $vendingMachine = VendingMachine::empty();
        $vendingMachine->restock([$product->value => 1], []);
        $this->insert($vendingMachine, ...array_fill(0, intdiv($product->priceInCents(), $smallestCoin->cents()), $smallestCoin));

        self::assertSame([], $vendingMachine->sell($product));
    }

    /**
     * @return iterable<string, array{Product}>
     */
    public static function products(): iterable
    {
        foreach (Product::cases() as $product) {
            yield $product->value => [$product];
        }
    }

    public function test_it_gives_the_change_when_the_customer_pays_too_much(): void
    {
        $vendingMachine = $this->machineWith(self::TEN_COINS_OF_EACH_CHANGE_VALUE, Coin::One);

        self::assertSame([Coin::TwentyFiveCents, Coin::TenCents], $vendingMachine->sell(Product::Water));
    }

    public function test_it_updates_both_stocks_after_a_sale(): void
    {
        $vendingMachine = $this->machineWith(self::TEN_COINS_OF_EACH_CHANGE_VALUE, Coin::One);

        $vendingMachine->sell(Product::Water);

        self::assertSame([4, 5, 5], $this->unitsIn($vendingMachine));
        self::assertSame([10, 9, 9, 1], $this->coinsIn($vendingMachine));
    }

    public function test_it_keeps_the_coins_of_a_sale_when_it_already_has_the_maximum_of_a_restock(): void
    {
        $vendingMachine = $this->machineWith(['1' => 999], Coin::One);

        $vendingMachine->sell(Product::Juice);

        self::assertSame(1000, $vendingMachine->coinStock->countOf(Coin::One));
    }

    public function test_it_has_no_coins_to_return_after_a_sale(): void
    {
        $vendingMachine = $this->machineWith(self::TEN_COINS_OF_EACH_CHANGE_VALUE, Coin::One);
        $vendingMachine->sell(Product::Juice);

        $this->expectException(NoCoinInsertedException::class);

        $vendingMachine->returnCoins();
    }

    public function test_it_has_nothing_to_sell_when_it_has_just_started(): void
    {
        $vendingMachine = VendingMachine::empty();
        $vendingMachine->insertCoin(Coin::One);

        $this->expectException(ProductSoldOutException::class);

        $vendingMachine->sell(Product::Water);
    }

    public function test_it_says_the_product_is_sold_out_before_asking_for_more_money(): void
    {
        $vendingMachine = VendingMachine::empty();
        $vendingMachine->restock(['WATER' => 1], self::TEN_COINS_OF_EACH_CHANGE_VALUE);
        $vendingMachine->insertCoin(Coin::One);

        $this->expectException(ProductSoldOutException::class);

        $vendingMachine->sell(Product::Soda);
    }

    public function test_it_does_not_sell_when_there_is_no_inserted_money(): void
    {
        $vendingMachine = $this->machineWith(self::TEN_COINS_OF_EACH_CHANGE_VALUE);

        $this->expectException(NotEnoughMoneyException::class);

        $vendingMachine->sell(Product::Water);
    }

    public function test_it_sells_after_a_rejection_when_the_customer_inserts_the_missing_money(): void
    {
        $vendingMachine = $this->machineWith(self::TEN_COINS_OF_EACH_CHANGE_VALUE, Coin::One);
        $this->assertRejects(NotEnoughMoneyException::class, $vendingMachine, Product::Soda);

        $vendingMachine->insertCoin(Coin::TwentyFiveCents);
        $vendingMachine->insertCoin(Coin::TwentyFiveCents);

        self::assertSame([], $vendingMachine->sell(Product::Soda));
    }

    public function test_it_gives_the_change_with_smaller_coins_when_the_largest_one_does_not_fit(): void
    {
        $coins = ['0.25' => 1, '0.10' => 3];
        $vendingMachine = $this->machineWith($coins, Coin::One, Coin::TwentyFiveCents, Coin::FiveCents);

        self::assertSame([Coin::TenCents, Coin::TenCents, Coin::TenCents], $vendingMachine->sell(Product::Juice));
    }

    public function test_it_never_gives_a_coin_of_one_as_change(): void
    {
        $coins = ['1' => 1, '0.25' => 5, '0.10' => 1];
        $vendingMachine = $this->machineWith($coins, Coin::One, Coin::One);

        self::assertSame([...array_fill(0, 5, Coin::TwentyFiveCents), Coin::TenCents], $vendingMachine->sell(Product::Water));
    }

    public function test_it_uses_the_inserted_coins_for_the_change_of_later_purchases_only(): void
    {
        $vendingMachine = $this->machineWith([], Coin::One, Coin::TwentyFiveCents);
        $this->assertRejects(NoExactChangeException::class, $vendingMachine, Product::Juice);
        self::assertSame([Coin::One, Coin::TwentyFiveCents], $vendingMachine->returnCoins());

        $this->insert($vendingMachine, ...array_fill(0, 4, Coin::TwentyFiveCents));
        self::assertSame([], $vendingMachine->sell(Product::Juice));

        $this->insert($vendingMachine, Coin::One, Coin::TwentyFiveCents);
        self::assertSame([Coin::TwentyFiveCents], $vendingMachine->sell(Product::Juice));
    }

    /**
     * @param class-string<DomainException> $reason
     * @param array<string, int> $stockedUnits
     * @param array<string, int> $stockedCoins
     */
    #[DataProvider('rejectedPurchases')]
    public function test_it_changes_nothing_when_it_rejects_a_purchase(string $reason, array $stockedUnits, array $stockedCoins, Product $product): void
    {
        $vendingMachine = VendingMachine::empty();
        $vendingMachine->restock($stockedUnits, $stockedCoins);
        $vendingMachine->insertCoin(Coin::One);
        $units = $this->unitsIn($vendingMachine);
        $coins = $this->coinsIn($vendingMachine);

        $this->assertRejects($reason, $vendingMachine, $product);

        self::assertSame($units, $this->unitsIn($vendingMachine));
        self::assertSame($coins, $this->coinsIn($vendingMachine));
        self::assertSame([Coin::One], $vendingMachine->returnCoins());
    }

    /**
     * @return iterable<string, array{class-string<DomainException>, array<string, int>, array<string, int>, Product}>
     */
    public static function rejectedPurchases(): iterable
    {
        yield 'the product is sold out' => [ProductSoldOutException::class, ['WATER' => 0, 'SODA' => 1], self::TEN_COINS_OF_EACH_CHANGE_VALUE, Product::Water];
        yield 'there is not enough money' => [NotEnoughMoneyException::class, self::FIVE_UNITS_OF_EACH_PRODUCT, self::TEN_COINS_OF_EACH_CHANGE_VALUE, Product::Soda];
        yield 'there is no exact change' => [NoExactChangeException::class, self::FIVE_UNITS_OF_EACH_PRODUCT, ['0.25' => 1], Product::Water];
        yield 'the coin stock is empty' => [NoExactChangeException::class, self::FIVE_UNITS_OF_EACH_PRODUCT, [], Product::Water];
    }

    /**
     * @param class-string<DomainException> $reason
     */
    private function assertRejects(string $reason, VendingMachine $vendingMachine, Product $product): void
    {
        try {
            $vendingMachine->sell($product);
        } catch (DomainException $exception) {
            self::assertInstanceOf($reason, $exception);

            return;
        }

        self::fail('The product was sold.');
    }

    /**
     * @param array<array-key, int> $coins
     */
    private function machineWith(array $coins, Coin ...$insertedCoins): VendingMachine
    {
        $vendingMachine = VendingMachine::empty();
        $vendingMachine->restock(self::FIVE_UNITS_OF_EACH_PRODUCT, $coins);
        $this->insert($vendingMachine, ...$insertedCoins);

        return $vendingMachine;
    }

    private function insert(VendingMachine $vendingMachine, Coin ...$coins): void
    {
        foreach ($coins as $coin) {
            $vendingMachine->insertCoin($coin);
        }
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
