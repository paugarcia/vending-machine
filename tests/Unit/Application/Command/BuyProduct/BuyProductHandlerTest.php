<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Command\BuyProduct;

use App\Application\Command\BuyProduct\BuyProductCommand;
use App\Application\Command\BuyProduct\BuyProductHandler;
use App\Domain\Exception\ProductNotFoundException;
use App\Domain\ValueObject\Coin;
use App\Domain\ValueObject\Product;
use App\Domain\VendingMachine;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Application\CopyingVendingMachineRepository;

final class BuyProductHandlerTest extends TestCase
{
    public function test_it_gives_the_product_and_the_change(): void
    {
        $buyProduct = new BuyProductHandler($this->vendingMachinesReadyToSellWater());

        $purchase = $buyProduct(new BuyProductCommand('WATER'));

        self::assertSame('WATER', $purchase->product);
        self::assertSame(['0.25', '0.10'], $purchase->change);
    }

    public function test_it_saves_the_machine_without_the_sold_product(): void
    {
        $vendingMachines = $this->vendingMachinesReadyToSellWater();

        new BuyProductHandler($vendingMachines)(new BuyProductCommand('WATER'));

        self::assertSame(0, $vendingMachines->get()->productStock->unitsOf(Product::Water));
    }

    public function test_it_keeps_the_inserted_money_when_the_product_is_not_found(): void
    {
        $vendingMachines = $this->vendingMachinesReadyToSellWater();

        try {
            new BuyProductHandler($vendingMachines)(new BuyProductCommand('TEA'));
            self::fail('The product was sold.');
        } catch (ProductNotFoundException) {
            self::assertSame([Coin::One], $vendingMachines->get()->returnCoins());
        }
    }

    private function vendingMachinesReadyToSellWater(): CopyingVendingMachineRepository
    {
        $vendingMachine = VendingMachine::empty();
        $vendingMachine->restock(['WATER' => 1], ['0.10' => 1, '0.25' => 1]);
        $vendingMachine->insertCoin(Coin::One);

        return new CopyingVendingMachineRepository($vendingMachine);
    }
}
