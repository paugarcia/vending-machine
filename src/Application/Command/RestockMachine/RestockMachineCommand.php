<?php

declare(strict_types=1);

namespace App\Application\Command\RestockMachine;

final readonly class RestockMachineCommand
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
