<?php

declare(strict_types=1);

namespace App\Application\RestockMachine;

final readonly class RestockMachineCommand
{
    /**
     * @param list<string> $quantities
     */
    public function __construct(public array $quantities) {}
}
