<?php

declare(strict_types=1);

namespace App\Application\Command\BuyProduct;

use App\Domain\Repository\VendingMachineRepository;
use App\Domain\ValueObject\Coin;
use App\Domain\ValueObject\Product;

final readonly class BuyProductHandler
{
    public function __construct(private VendingMachineRepository $vendingMachines) {}

    public function __invoke(BuyProductCommand $command): BuyProductResponse
    {
        $product = Product::fromValue($command->product);
        $vendingMachine = $this->vendingMachines->get();
        $change = $vendingMachine->sell($product);
        $this->vendingMachines->save($vendingMachine);

        return new BuyProductResponse(
            product: $product->value,
            change: array_map(static fn(Coin $coin): string => $coin->value, $change),
        );
    }
}
