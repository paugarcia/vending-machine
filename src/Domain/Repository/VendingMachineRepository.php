<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\VendingMachine;

interface VendingMachineRepository
{
    public function get(): VendingMachine;

    public function save(VendingMachine $vendingMachine): void;
}
