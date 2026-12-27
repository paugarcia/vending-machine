<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use App\Domain\Exception\NoExactChangeException;

final readonly class CoinStock
{
    /**
     * @param list<Coin> $coins
     */
    public function __construct(private array $coins) {}

    public function countOf(Coin $coin): int
    {
        return count(array_keys($this->coins, $coin, true));
    }

    /**
     * @param list<Coin> $coins
     */
    public function add(array $coins): self
    {
        return new self([...$this->coins, ...$coins]);
    }

    /**
     * @param list<Coin> $coins
     */
    public function remove(array $coins): self
    {
        $remaining = $this->coins;

        foreach ($coins as $coin) {
            $position = array_search($coin, $remaining, true);

            if ($position === false) {
                throw new NoExactChangeException();
            }

            unset($remaining[$position]);
        }

        return new self(array_values($remaining));
    }

    /**
     * @return list<Coin>
     */
    public function changeFor(int $cents): array
    {
        foreach (range($this->mostCoinsWithin($cents, Coin::TwentyFiveCents), 0) as $twentyFives) {
            $centsAfterTwentyFives = $cents - $twentyFives * Coin::TwentyFiveCents->cents();

            foreach (range($this->mostCoinsWithin($centsAfterTwentyFives, Coin::TenCents), 0) as $tens) {
                $centsAfterTens = $centsAfterTwentyFives - $tens * Coin::TenCents->cents();
                $fives = $this->mostCoinsWithin($centsAfterTens, Coin::FiveCents);

                if ($fives * Coin::FiveCents->cents() === $centsAfterTens) {
                    return [
                        ...array_fill(0, $twentyFives, Coin::TwentyFiveCents),
                        ...array_fill(0, $tens, Coin::TenCents),
                        ...array_fill(0, $fives, Coin::FiveCents),
                    ];
                }
            }
        }

        throw new NoExactChangeException();
    }

    private function mostCoinsWithin(int $cents, Coin $coin): int
    {
        return min(intdiv($cents, $coin->cents()), $this->countOf($coin));
    }
}
