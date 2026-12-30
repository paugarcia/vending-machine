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

<a name="glossary"></a>

## Ubiquitous Language

*The vocabulary used across the specifications, domain model and tests.*

### Actors

| Term | Meaning |
| --- | --- |
| Customer | A person who interacts with the machine to purchase a product. |
| Technician | A person responsible for inspecting and replenishing the machine's stock. |

### Domain concepts

| Term | Meaning |
| --- | --- |
| Product | An item available for purchase, with a price and a selector. |
| Accepted coin | A coin the machine accepts as payment. |
| Inserted money | Coins inserted by the customer that have not yet been spent or returned. |
| Change | Coins returned to cover the difference between payment and price. |
| Product stock | The available quantity of each product. |
| Coin stock | The quantity of each coin denomination held by the machine, excluding inserted money. |

### Business actions

| Term | Meaning |
| --- | --- |
| Insert coin | Add a coin to the customer's inserted money. |
| Return coins | Return the exact coins inserted by the customer. |
| Buy product | Purchase a product using the inserted money. |
| Restock | Set the available quantities of products and coins. |
| Show products | Display products, prices and availability. |
| Show stock | Inspect the current product and coin stock. |

For changes to these specs, see the [writing and review guidelines](../rules/specs.md).
