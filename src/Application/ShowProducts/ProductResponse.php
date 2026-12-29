<?php

declare(strict_types=1);

namespace App\Application\ShowProducts;

final readonly class ProductResponse
{
    public function __construct(
        public string $name,
        public int $priceInCents,
        public bool $isSoldOut,
    ) {}
}
