<?php

declare(strict_types=1);

namespace App\Application\Command\RestockMachine;

use App\Domain\Repository\VendingMachineRepository;

final readonly class RestockMachineHandler
{
    public function __construct(private VendingMachineRepository $vendingMachines) {}

    public function __invoke(RestockMachineCommand $command): void
    {
        $vendingMachine = $this->vendingMachines->get();
        $vendingMachine->restock($command->units, $command->coins);
        $this->vendingMachines->save($vendingMachine);
    }
}
