<?php

declare(strict_types=1);

namespace App\Application\Query\ShowStock;

final readonly class ShowStockResponse
{
    /**
     * @param array<array-key, int> $units
     * @param array<array-key, int> $coins
     */
    public function __construct(
        public array $units,
        public array $coins,
    ) {}
}
