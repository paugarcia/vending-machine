<?php

declare(strict_types=1);

namespace Tests\Unit\Application\BuyProduct;

use App\Application\BuyProduct\BuyProductCommand;
use App\Application\BuyProduct\BuyProductHandler;
use App\Domain\ValueObject\Coin;
use App\Domain\ValueObject\CoinStock;
use App\Domain\ValueObject\Product;
use App\Domain\ValueObject\ProductStock;
use App\Domain\VendingMachine;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Application\CopyingVendingMachineRepository;

final class BuyProductHandlerTest extends TestCase
{
    public function test_it_gives_the_product_followed_by_the_change(): void
    {
        $buyProduct = new BuyProductHandler($this->vendingMachinesReadyToSellWater());

        self::assertSame(['WATER', '0.25', '0.10'], $buyProduct(new BuyProductCommand('WATER')));
    }

    public function test_it_saves_the_machine_without_the_sold_product(): void
    {
        $vendingMachines = $this->vendingMachinesReadyToSellWater();

        new BuyProductHandler($vendingMachines)(new BuyProductCommand('WATER'));

        self::assertSame(0, $vendingMachines->get()->productStock->unitsOf(Product::Water));
    }

    private function vendingMachinesReadyToSellWater(): CopyingVendingMachineRepository
    {
        $vendingMachine = VendingMachine::stockedWith(
            new ProductStock([Product::Water]),
            new CoinStock([Coin::TenCents, Coin::TwentyFiveCents]),
        );
        $vendingMachine->insertCoin(Coin::One);

        return new CopyingVendingMachineRepository($vendingMachine);
    }
}
