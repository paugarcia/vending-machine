<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Command\RestockMachine;

use App\Application\Command\RestockMachine\RestockMachineCommand;
use App\Application\Command\RestockMachine\RestockMachineHandler;
use App\Domain\ValueObject\Product;
use App\Domain\VendingMachine;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Application\CopyingVendingMachineRepository;

final class RestockMachineHandlerTest extends TestCase
{
    public function test_it_saves_the_restocked_machine(): void
    {
        $vendingMachines = new CopyingVendingMachineRepository(VendingMachine::empty());

        new RestockMachineHandler($vendingMachines)(new RestockMachineCommand(['WATER' => 10], []));

        self::assertSame(10, $vendingMachines->get()->productStock->unitsOf(Product::Water));
    }
}
