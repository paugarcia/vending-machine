<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use App\Domain\Exception\ServiceNotValidException;

final readonly class StockQuantities
{
    private const string NAME_AND_QUANTITY_UP_TO_999 = '/^(.+)=0*([0-9]{1,3})$/D';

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
        if (preg_match(self::NAME_AND_QUANTITY_UP_TO_999, $writtenQuantity, $matches) !== 1) {
            throw new ServiceNotValidException();
        }

        return [$matches[1], (int) $matches[2]];
    }
}
