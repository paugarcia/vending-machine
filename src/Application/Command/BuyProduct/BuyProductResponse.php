<?php

declare(strict_types=1);

namespace App\Application\Command\BuyProduct;

final readonly class BuyProductResponse
{
    /**
     * @param list<string> $change
     */
    public function __construct(
        public string $product,
        public array $change,
    ) {}
}
