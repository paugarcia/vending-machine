<?php

declare(strict_types=1);

namespace App\Application\Command\InsertCoin;

use App\Domain\Repository\VendingMachineRepository;
use App\Domain\ValueObject\Coin;

final readonly class InsertCoinHandler
{
    public function __construct(private VendingMachineRepository $vendingMachines) {}

    public function __invoke(InsertCoinCommand $command): void
    {
        $vendingMachine = $this->vendingMachines->get();
        $vendingMachine->insertCoin(Coin::fromValue($command->coin));
        $this->vendingMachines->save($vendingMachine);
    }
}
