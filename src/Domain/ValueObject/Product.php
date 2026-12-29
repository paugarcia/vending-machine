<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use App\Domain\Exception\ProductNotFoundException;

enum Product: string
{
    case Water = 'WATER';
    case Juice = 'JUICE';
    case Soda = 'SODA';

    public static function fromValue(string $value): self
    {
        return self::tryFrom($value) ?? throw new ProductNotFoundException();
    }

    public function priceInCents(): int
    {
        return match ($this) {
            self::Water => 65,
            self::Juice => 100,
            self::Soda => 150,
        };
    }
}
