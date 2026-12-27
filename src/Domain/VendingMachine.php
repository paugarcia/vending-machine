<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Exception\NoCoinInsertedException;
use App\Domain\ValueObject\Coin;
use App\Domain\ValueObject\InsertedMoney;

final class VendingMachine
{
    private function __construct(private InsertedMoney $insertedMoney) {}

    public static function empty(): self
    {
        return new self(InsertedMoney::none());
    }

    public function insertCoin(Coin $coin): void
    {
        $this->insertedMoney = $this->insertedMoney->add($coin);
    }

    /**
     * @return list<Coin>
     */
    public function returnCoins(): array
    {
        if ($this->insertedMoney->isEmpty()) {
            throw new NoCoinInsertedException();
        }

        $coins = $this->insertedMoney->coins;
        $this->insertedMoney = InsertedMoney::none();

        return $coins;
    }
}
