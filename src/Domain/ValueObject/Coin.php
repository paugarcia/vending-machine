<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use App\Domain\Exception\CoinNotAcceptedException;

enum Coin: string
{
    case FiveCents = '0.05';
    case TenCents = '0.10';
    case TwentyFiveCents = '0.25';
    case One = '1';

    public static function fromValue(string $value): self
    {
        return self::tryFrom($value) ?? throw new CoinNotAcceptedException();
    }

    public function cents(): int
    {
        return match ($this) {
            self::FiveCents => 5,
            self::TenCents => 10,
            self::TwentyFiveCents => 25,
            self::One => 100,
        };
    }
}
