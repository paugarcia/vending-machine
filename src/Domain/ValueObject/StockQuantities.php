<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use App\Domain\Exception\ServiceNotValidException;

final readonly class StockQuantities
{
    private const string NAME_AND_QUANTITY = '/^(.+)=([0-9]+)$/D';
    private const int MAXIMUM_QUANTITY = 999;

    /**
     * @param array<string, int> $units
     * @param array<array-key, int> $coins
     */
    private function __construct(public array $units, public array $coins) {}

    /**
     * @param list<string> $writtenQuantities
     */
    public static function fromWritten(array $writtenQuantities): self
    {
        if ($writtenQuantities === []) {
            throw new ServiceNotValidException();
        }

        $units = [];
        $coins = [];

        foreach ($writtenQuantities as $writtenQuantity) {
            [$name, $quantity] = self::read($writtenQuantity);
            $isRepeated = isset($units[$name]) || isset($coins[$name]);
            $isProduct = Product::tryFrom($name) !== null;
            $isAcceptedCoin = Coin::tryFrom($name) !== null;

            if ($isRepeated || (!$isProduct && !$isAcceptedCoin)) {
                throw new ServiceNotValidException();
            }

            if ($isProduct) {
                $units[$name] = $quantity;
            } else {
                $coins[$name] = $quantity;
            }
        }

        return new self($units, $coins);
    }

    /**
     * @return array{string, int}
     */
    private static function read(string $writtenQuantity): array
    {
        $isWellWritten = preg_match(self::NAME_AND_QUANTITY, $writtenQuantity, $matches) === 1;

        if (!$isWellWritten || (int) $matches[2] > self::MAXIMUM_QUANTITY) {
            throw new ServiceNotValidException();
        }

        return [$matches[1], (int) $matches[2]];
    }
}
