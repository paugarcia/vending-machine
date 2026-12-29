<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Command\ReturnCoins;

use App\Application\Command\ReturnCoins\ReturnCoinsCommand;
use App\Application\Command\ReturnCoins\ReturnCoinsHandler;
use App\Domain\Exception\NoCoinInsertedException;
use App\Domain\ValueObject\Coin;
use App\Domain\VendingMachine;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Application\CopyingVendingMachineRepository;

final class ReturnCoinsHandlerTest extends TestCase
{
    public function test_it_gives_back_the_value_of_each_inserted_coin(): void
    {
        $returnCoins = new ReturnCoinsHandler($this->vendingMachinesWithCoins());

        self::assertSame(['1', '0.10'], $returnCoins(new ReturnCoinsCommand()));
    }

    public function test_it_saves_the_machine_without_the_returned_coins(): void
    {
        $vendingMachines = $this->vendingMachinesWithCoins();

        new ReturnCoinsHandler($vendingMachines)(new ReturnCoinsCommand());

        $this->expectException(NoCoinInsertedException::class);
        $vendingMachines->get()->returnCoins();
    }

    private function vendingMachinesWithCoins(): CopyingVendingMachineRepository
    {
        $vendingMachine = VendingMachine::empty();
        $vendingMachine->insertCoin(Coin::One);
        $vendingMachine->insertCoin(Coin::TenCents);

        return new CopyingVendingMachineRepository($vendingMachine);
    }
}
