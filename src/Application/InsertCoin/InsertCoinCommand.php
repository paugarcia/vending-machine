<?php

declare(strict_types=1);

namespace App\Application\InsertCoin;

final readonly class InsertCoinCommand
{
    public function __construct(public string $coin) {}
}
