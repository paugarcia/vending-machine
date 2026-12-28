<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use App\Domain\Exception\NoExactChangeException;

final readonly class CoinStock
{
    /**
     * @param array<array-key, int> $counts
     */
    private function __construct(private array $counts) {}

    public static function empty(): self
    {
        return new self([]);
    }

    public function countOf(Coin $coin): int
    {
        return $this->counts[$coin->value] ?? 0;
    }

    public function updatedWith(StockQuantities $newQuantities): self
    {
        return new self($newQuantities->coins + $this->counts);
    }

    /**
     * @param list<Coin> $coins
     */
    public function add(array $coins): self
    {
        $counts = $this->counts;

        foreach ($coins as $coin) {
            $counts[$coin->value] = ($counts[$coin->value] ?? 0) + 1;
        }

        return new self($counts);
    }

    /**
     * @param list<Coin> $coins
     */
    public function remove(array $coins): self
    {
        $counts = $this->counts;

        foreach ($coins as $coin) {
            $count = $counts[$coin->value] ?? 0;

            if ($count === 0) {
                throw new NoExactChangeException();
            }

            $counts[$coin->value] = $count - 1;
        }

        return new self($counts);
    }

    /**
     * @return list<Coin>
     */
    public function changeFor(int $cents): array
    {
        foreach (range($this->mostCoinsWithin($cents, Coin::TwentyFiveCents), 0) as $twentyFives) {
            $centsAfterTwentyFives = $cents - $twentyFives * Coin::TwentyFiveCents->cents();
            $tens = $this->mostCoinsWithin($centsAfterTwentyFives, Coin::TenCents);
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

        throw new NoExactChangeException();
    }

    private function mostCoinsWithin(int $cents, Coin $coin): int
    {
        return min(intdiv($cents, $coin->cents()), $this->countOf($coin));
    }
}
