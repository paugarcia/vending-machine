<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Exception\NoCoinInsertedException;
use App\Domain\Exception\TooManyCoinsException;
use App\Domain\ValueObject\Coin;
use App\Domain\VendingMachine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class VendingMachineTest extends TestCase
{
    /**
     * @param list<Coin> $coins
     */
    #[DataProvider('insertedCoins')]
    public function test_it_gives_back_the_same_coins_in_the_order_they_were_inserted(array $coins): void
    {
        $vendingMachine = $this->vendingMachineWith(...$coins);

        self::assertSame($coins, $vendingMachine->returnCoins());
    }

    /**
     * @return iterable<string, array{list<Coin>}>
     */
    public static function insertedCoins(): iterable
    {
        yield 'a single coin' => [[Coin::FiveCents]];
        yield 'two equal coins' => [[Coin::TenCents, Coin::TenCents]];
        yield 'a coin of one' => [[Coin::One]];
        yield 'different coins' => [[Coin::One, Coin::TwentyFiveCents, Coin::TenCents]];
        yield 'different coins in another order' => [[Coin::TenCents, Coin::One, Coin::TwentyFiveCents]];
    }

    public function test_it_has_no_coins_to_return_when_nothing_was_inserted(): void
    {
        $vendingMachine = VendingMachine::empty();

        $this->expectException(NoCoinInsertedException::class);

        $vendingMachine->returnCoins();
    }

    public function test_it_has_no_coins_to_return_when_they_were_already_given_back(): void
    {
        $vendingMachine = $this->vendingMachineWith(Coin::TenCents);
        $vendingMachine->returnCoins();

        $this->expectException(NoCoinInsertedException::class);

        $vendingMachine->returnCoins();
    }

    public function test_it_accepts_a_coin_when_it_reaches_the_limit_of_30(): void
    {
        $vendingMachine = $this->vendingMachineWith(...array_fill(0, 29, Coin::FiveCents));

        $vendingMachine->insertCoin(Coin::FiveCents);

        self::assertCount(30, $vendingMachine->returnCoins());
    }

    public function test_it_rejects_a_coin_when_it_already_holds_30(): void
    {
        $vendingMachine = $this->vendingMachineWith(...array_fill(0, 30, Coin::FiveCents));

        $this->expectException(TooManyCoinsException::class);

        $vendingMachine->insertCoin(Coin::FiveCents);
    }

    public function test_it_keeps_the_inserted_money_when_it_rejects_a_coin_over_the_limit(): void
    {
        $coins = array_fill(0, 30, Coin::FiveCents);
        $vendingMachine = $this->vendingMachineWith(...$coins);

        try {
            $vendingMachine->insertCoin(Coin::One);
            self::fail('The coin over the limit was accepted.');
        } catch (TooManyCoinsException) {
            self::assertSame($coins, $vendingMachine->returnCoins());
        }
    }

    private function vendingMachineWith(Coin ...$coins): VendingMachine
    {
        $vendingMachine = VendingMachine::empty();

        foreach ($coins as $coin) {
            $vendingMachine->insertCoin($coin);
        }

        return $vendingMachine;
    }
}
