# Functional specs

[← Back to the README](../../README.md#documentation) · [Architecture](../architecture.md)

Each spec explains what the machine does, why it behaves that way and which tests cover the examples.

## Index

| Spec | Actions | What to look for |
| --- | --- | --- |
| [0001 · Insert and return coins](0001-insert-and-return-coins.md) | Coins, `RETURN-COIN` | Which coins can I insert, and which ones do I get back if I cancel? |
| [0002 · Buy a product](0002-buy-a-product.md) | `GET-<PRODUCT>` | How does the machine choose change? What happens if a sale fails? |
| [0003 · Restock the machine](0003-restock-the-machine.md) | `SERVICE` | What happens to quantities I leave out when restocking? |
| [0004 · Show the products](0004-show-the-products.md) | `PRODUCTS` | How can I see prices and tell which products are sold out? |
| [0005 · Show the stock](0005-show-the-stock.md) | `STOCK` | How many units and coins are left, and when can I check? |

### From a rule to a test

If the machine can't give exact change, can the customer still get their money back?
See **E8** in the [purchase examples](0002-buy-a-product.md#examples). The **Verified by** column points to the tests for that example, including [the full console session](../../tests/Acceptance/there-is-no-exact-change.txt).

## Glossary

| Term | Meaning |
| --- | --- |
| Accepted coin | A coin whose value is listed in the [payment rules](0001-insert-and-return-coins.md#rules). |
| Inserted money | Coins the customer has inserted and can still reclaim. |
| Return coins | Give the customer back the exact coins they inserted when they cancel. |
| Change | Coins the machine pays out after a sale to cover the difference between the payment and the price. |
| Product | An item the machine sells, with a price and a selector. |
| Product stock | The number of units left for each product. |
| Coin stock | The number of coins the machine holds for each denomination. Coins awaiting a purchase or a refund are counted separately as inserted money. |
| Technician | The person who checks and replenishes product and coin stock. |
| Restock | Set the quantities listed in `SERVICE` to their new values. All other quantities stay the same. |

For changes to these specs, see the [writing and review guidelines](../rules/specs.md).
