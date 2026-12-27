<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\ValueObject;

use App\Domain\Exception\NoExactChangeException;
use App\Domain\ValueObject\Coin;
use App\Domain\ValueObject\CoinStock;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CoinStockTest extends TestCase
{
    /**
     * @param list<Coin> $expectedChange
     */
    #[DataProvider('possibleChanges')]
    public function test_it_gives_the_exact_change_with_the_fewest_coins(CoinStock $coinStock, int $cents, array $expectedChange): void
    {
        self::assertSame($expectedChange, $coinStock->changeFor($cents));
    }

    /**
     * @return iterable<string, array{CoinStock, int, list<Coin>}>
     */
    public static function possibleChanges(): iterable
    {
        yield 'nothing to give' => [new CoinStock([]), 0, []];
        yield 'one coin of each value, from the largest to the smallest' => [
            self::stockOf(fives: 10, tens: 10, twentyFives: 10),
            40,
            [Coin::TwentyFiveCents, Coin::TenCents, Coin::FiveCents],
        ];
        yield 'the largest coin does not lead to the exact change' => [
            self::stockOf(tens: 3, twentyFives: 1),
            30,
            [Coin::TenCents, Coin::TenCents, Coin::TenCents],
        ];
        yield 'only some of the largest coins lead to the exact change' => [
            self::stockOf(tens: 3, twentyFives: 3),
            80,
            [Coin::TwentyFiveCents, Coin::TwentyFiveCents, Coin::TenCents, Coin::TenCents, Coin::TenCents],
        ];
        yield 'the larger coins run out' => [
            self::stockOf(fives: 4, tens: 1),
            30,
            [Coin::TenCents, Coin::FiveCents, Coin::FiveCents, Coin::FiveCents, Coin::FiveCents],
        ];
    }

    #[DataProvider('impossibleChanges')]
    public function test_it_has_no_exact_change_when_no_combination_makes_it(CoinStock $coinStock, int $cents): void
    {
        $this->expectException(NoExactChangeException::class);

        $coinStock->changeFor($cents);
    }

    /**
     * @return iterable<string, array{CoinStock, int}>
     */
    public static function impossibleChanges(): iterable
    {
        yield 'the stock is empty' => [new CoinStock([]), 5];
        yield 'the coins do not add up to enough' => [self::stockOf(fives: 1, tens: 1), 20];
        yield 'the coins are too large' => [self::stockOf(tens: 10, twentyFives: 10), 5];
        yield 'only coins of one could make it' => [new CoinStock([Coin::One]), 100];
    }

    public function test_it_keeps_the_coins_it_is_not_asked_to_remove(): void
    {
        $coinStock = self::stockOf(fives: 1, tens: 2)->remove([Coin::TenCents]);

        self::assertSame(1, $coinStock->countOf(Coin::TenCents));
        self::assertSame(1, $coinStock->countOf(Coin::FiveCents));
    }

    public function test_it_cannot_remove_a_coin_it_does_not_have(): void
    {
        $this->expectException(NoExactChangeException::class);

        self::stockOf(tens: 1)->remove([Coin::TenCents, Coin::TenCents]);
    }

    private static function stockOf(int $fives = 0, int $tens = 0, int $twentyFives = 0): CoinStock
    {
        return new CoinStock([
            ...array_fill(0, $fives, Coin::FiveCents),
            ...array_fill(0, $tens, Coin::TenCents),
            ...array_fill(0, $twentyFives, Coin::TwentyFiveCents),
        ]);
    }
}
