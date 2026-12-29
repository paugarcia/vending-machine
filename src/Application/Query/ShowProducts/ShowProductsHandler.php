<?php

declare(strict_types=1);

namespace App\Application\Query\ShowProducts;

use App\Domain\Repository\VendingMachineRepository;
use App\Domain\ValueObject\Product;

final readonly class ShowProductsHandler
{
    public function __construct(private VendingMachineRepository $vendingMachines) {}

    /**
     * @return list<ProductResponse>
     */
    public function __invoke(ShowProductsQuery $query): array
    {
        $productStock = $this->vendingMachines->get()->productStock;

        return array_map(static fn(Product $product): ProductResponse => new ProductResponse(
            name: $product->value,
            priceInCents: $product->priceInCents(),
            isSoldOut: $productStock->isSoldOut($product),
        ), Product::cases());
    }
}
