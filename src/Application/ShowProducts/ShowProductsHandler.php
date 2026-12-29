<?php

declare(strict_types=1);

namespace App\Application\ShowProducts;

use App\Domain\Repository\VendingMachineRepository;
use App\Domain\ValueObject\Product;

final readonly class ShowProductsHandler
{
    public function __construct(private VendingMachineRepository $vendingMachines) {}

    /**
     * @return list<array{name: string, priceInCents: int, isSoldOut: bool}>
     */
    public function __invoke(ShowProductsCommand $command): array
    {
        $productStock = $this->vendingMachines->get()->productStock;

        return array_map(static fn(Product $product): array => [
            'name' => $product->value,
            'priceInCents' => $product->priceInCents(),
            'isSoldOut' => $productStock->isSoldOut($product),
        ], Product::cases());
    }
}
