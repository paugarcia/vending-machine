<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Command\InsertCoin;

use App\Application\Command\InsertCoin\InsertCoinCommand;
use App\Application\Command\InsertCoin\InsertCoinHandler;
use App\Domain\Exception\CoinNotAcceptedException;
use App\Domain\ValueObject\Coin;
use App\Domain\VendingMachine;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Application\CopyingVendingMachineRepository;

final class InsertCoinHandlerTest extends TestCase
{
    public function test_it_saves_the_machine_with_the_inserted_coin(): void
    {
        $vendingMachines = new CopyingVendingMachineRepository(VendingMachine::empty());

        new InsertCoinHandler($vendingMachines)(new InsertCoinCommand('0.25'));

        self::assertSame([Coin::TwentyFiveCents], $vendingMachines->get()->returnCoins());
    }

    public function test_it_keeps_the_inserted_money_when_the_coin_is_not_accepted(): void
    {
        $vendingMachines = new CopyingVendingMachineRepository(VendingMachine::empty());
        $insertCoin = new InsertCoinHandler($vendingMachines);
        $insertCoin(new InsertCoinCommand('0.25'));

        try {
            $insertCoin(new InsertCoinCommand('0.50'));
            self::fail('The coin was accepted.');
        } catch (CoinNotAcceptedException) {
            self::assertSame([Coin::TwentyFiveCents], $vendingMachines->get()->returnCoins());
        }
    }

    public function test_it_says_the_coin_is_not_accepted_when_the_machine_already_holds_30(): void
    {
        $vendingMachine = VendingMachine::empty();

        foreach (array_fill(0, 30, Coin::FiveCents) as $coin) {
            $vendingMachine->insertCoin($coin);
        }

        $insertCoin = new InsertCoinHandler(new CopyingVendingMachineRepository($vendingMachine));

        $this->expectException(CoinNotAcceptedException::class);

        $insertCoin(new InsertCoinCommand('0.50'));
    }
}
