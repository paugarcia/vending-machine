<?php

declare(strict_types=1);

namespace App\Application\Query\ShowStock;

use App\Domain\Repository\VendingMachineRepository;
use App\Domain\ValueObject\Coin;
use App\Domain\ValueObject\Product;

final readonly class ShowStockHandler
{
    public function __construct(private VendingMachineRepository $vendingMachines) {}

    public function __invoke(ShowStockQuery $query): ShowStockResponse
    {
        $stock = $this->vendingMachines->get()->stock();
        $units = [];
        $coins = [];

        foreach (Product::cases() as $product) {
            $units[$product->value] = $stock->productStock->unitsOf($product);
        }

        foreach (Coin::cases() as $coin) {
            $coins[$coin->value] = $stock->coinStock->countOf($coin);
        }

        return new ShowStockResponse($units, $coins);
    }
}
