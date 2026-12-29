<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use App\Domain\Exception\ServiceNotValidException;

final readonly class StockQuantities
{
    private const int MAXIMUM_QUANTITY = 999;

    /**
     * @param array<array-key, int> $units
     * @param array<array-key, int> $coins
     */
    private function __construct(public array $units, public array $coins) {}

    /**
     * @param array<array-key, int> $units
     * @param array<array-key, int> $coins
     */
    public static function of(array $units, array $coins): self
    {
        $areProducts = array_all($units, static fn(int $quantity, int|string $name): bool => Product::tryFrom((string) $name) !== null);
        $areAcceptedCoins = array_all($coins, static fn(int $quantity, int|string $value): bool => Coin::tryFrom((string) $value) !== null);
        $quantities = [...array_values($units), ...array_values($coins)];
        $areAllowed = array_all($quantities, static fn(int $quantity): bool => $quantity >= 0 && $quantity <= self::MAXIMUM_QUANTITY);

        if ($quantities === [] || !$areProducts || !$areAcceptedCoins || !$areAllowed) {
            throw new ServiceNotValidException();
        }

        return new self($units, $coins);
    }
}
