<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\ValueObject;

use App\Domain\Exception\CoinNotAcceptedException;
use App\Domain\ValueObject\Coin;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CoinTest extends TestCase
{
    #[DataProvider('acceptedCoins')]
    public function test_it_accepts_a_coin_when_the_machine_takes_its_value(string $value, Coin $coin): void
    {
        self::assertSame($coin, Coin::fromValue($value));
    }

    /**
     * @return iterable<string, array{string, Coin}>
     */
    public static function acceptedCoins(): iterable
    {
        yield 'five cents' => ['0.05', Coin::FiveCents];
        yield 'ten cents' => ['0.10', Coin::TenCents];
        yield 'twenty-five cents' => ['0.25', Coin::TwentyFiveCents];
        yield 'one' => ['1', Coin::One];
    }

    #[DataProvider('otherCoins')]
    public function test_it_rejects_a_coin_when_the_machine_does_not_take_its_value(string $value): void
    {
        $this->expectException(CoinNotAcceptedException::class);

        Coin::fromValue($value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function otherCoins(): iterable
    {
        yield 'one cent' => ['0.01'];
        yield 'fifty cents' => ['0.50'];
        yield 'two' => ['2'];
        yield 'zero' => ['0'];
        yield 'an accepted value written in another way' => ['1.00'];
    }
}
