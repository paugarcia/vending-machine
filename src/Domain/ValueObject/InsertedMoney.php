<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use App\Domain\Exception\NotEnoughMoneyException;
use App\Domain\Exception\TooManyCoinsException;

final readonly class InsertedMoney
{
    private const int MAXIMUM_COINS = 30;

    /**
     * @param list<Coin> $coins
     */
    private function __construct(public array $coins) {}

    public static function none(): self
    {
        return new self([]);
    }

    public function add(Coin $coin): self
    {
        if (count($this->coins) >= self::MAXIMUM_COINS) {
            throw new TooManyCoinsException();
        }

        return new self([...$this->coins, $coin]);
    }

    public function isEmpty(): bool
    {
        return $this->coins === [];
    }

    public function centsLeftAfterPaying(int $priceInCents): int
    {
        $cents = array_sum(array_map(static fn(Coin $coin): int => $coin->cents(), $this->coins));

        if ($cents < $priceInCents) {
            throw new NotEnoughMoneyException();
        }

        return $cents - $priceInCents;
    }
}
