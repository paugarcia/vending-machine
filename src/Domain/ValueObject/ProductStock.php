<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use App\Domain\Exception\ProductSoldOutException;

final readonly class ProductStock
{
    /**
     * @param list<Product> $units
     */
    public function __construct(private array $units) {}

    public function unitsOf(Product $product): int
    {
        return count(array_keys($this->units, $product, true));
    }

    public function remove(Product $product): self
    {
        $position = array_search($product, $this->units, true);

        if ($position === false) {
            throw new ProductSoldOutException();
        }

        $units = $this->units;
        unset($units[$position]);

        return new self(array_values($units));
    }
}
