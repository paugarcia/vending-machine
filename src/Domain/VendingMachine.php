<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Exception\NoCoinInsertedException;
use App\Domain\ValueObject\Coin;
use App\Domain\ValueObject\CoinStock;
use App\Domain\ValueObject\InsertedMoney;
use App\Domain\ValueObject\Product;
use App\Domain\ValueObject\ProductStock;

final class VendingMachine
{
    private function __construct(
        public private(set) ProductStock $productStock,
        public private(set) CoinStock $coinStock,
        private InsertedMoney $insertedMoney,
    ) {}

    public static function empty(): self
    {
        return self::stockedWith(new ProductStock([]), new CoinStock([]));
    }

    public static function stockedWith(ProductStock $productStock, CoinStock $coinStock): self
    {
        return new self($productStock, $coinStock, InsertedMoney::none());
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

    /**
     * @return list<Coin>
     */
    public function sell(Product $product): array
    {
        $productStock = $this->productStock->remove($product);
        $remainingCents = $this->insertedMoney->centsLeftAfterPaying($product->priceInCents());
        $change = $this->coinStock->changeFor($remainingCents);
        $coinStock = $this->coinStock->remove($change)->add($this->insertedMoney->coins);

        $this->productStock = $productStock;
        $this->coinStock = $coinStock;
        $this->insertedMoney = InsertedMoney::none();

        return $change;
    }
}
