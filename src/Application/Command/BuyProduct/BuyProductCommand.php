<?php

declare(strict_types=1);

namespace App\Application\Command\BuyProduct;

final readonly class BuyProductCommand
{
    public function __construct(public string $product) {}
}
