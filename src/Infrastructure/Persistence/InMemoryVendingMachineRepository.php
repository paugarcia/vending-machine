<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Repository\VendingMachineRepository;
use App\Domain\VendingMachine;

final class InMemoryVendingMachineRepository implements VendingMachineRepository
{
    private VendingMachine $vendingMachine;

    public function __construct()
    {
        $this->vendingMachine = VendingMachine::empty();
    }

    public function get(): VendingMachine
    {
        return $this->vendingMachine;
    }

    public function save(VendingMachine $vendingMachine): void
    {
        $this->vendingMachine = $vendingMachine;
    }
}
