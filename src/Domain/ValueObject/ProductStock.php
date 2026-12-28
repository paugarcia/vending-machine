<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use App\Domain\Exception\ProductSoldOutException;

final readonly class ProductStock
{
    /**
     * @param array<string, int> $units
     */
    private function __construct(private array $units) {}

    public static function empty(): self
    {
        return new self([]);
    }

    public function unitsOf(Product $product): int
    {
        return $this->units[$product->value] ?? 0;
    }

    public function updatedWith(StockQuantities $newQuantities): self
    {
        return new self($newQuantities->units + $this->units);
    }

    public function remove(Product $product): self
    {
        $units = $this->unitsOf($product);

        if ($units === 0) {
            throw new ProductSoldOutException();
        }

        return new self([$product->value => $units - 1] + $this->units);
    }
}
