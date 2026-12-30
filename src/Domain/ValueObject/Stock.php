<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

final readonly class Stock
{
    public function __construct(
        public ProductStock $productStock,
        public CoinStock $coinStock,
    ) {}
}
