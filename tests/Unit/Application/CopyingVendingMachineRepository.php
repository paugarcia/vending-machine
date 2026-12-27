<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use App\Domain\Repository\VendingMachineRepository;
use App\Domain\VendingMachine;

final class CopyingVendingMachineRepository implements VendingMachineRepository
{
    public function __construct(private VendingMachine $vendingMachine = new VendingMachine()) {}

    public function get(): VendingMachine
    {
        return clone $this->vendingMachine;
    }

    public function save(VendingMachine $vendingMachine): void
    {
        $this->vendingMachine = clone $vendingMachine;
    }
}
