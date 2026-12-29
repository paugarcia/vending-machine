<?php

declare(strict_types=1);

namespace App\Application\Command\ReturnCoins;

use App\Domain\Repository\VendingMachineRepository;
use App\Domain\ValueObject\Coin;

final readonly class ReturnCoinsHandler
{
    public function __construct(private VendingMachineRepository $vendingMachines) {}

    /**
     * @return list<string>
     */
    public function __invoke(ReturnCoinsCommand $command): array
    {
        $vendingMachine = $this->vendingMachines->get();
        $coins = $vendingMachine->returnCoins();
        $this->vendingMachines->save($vendingMachine);

        return array_map(static fn(Coin $coin): string => $coin->value, $coins);
    }
}
