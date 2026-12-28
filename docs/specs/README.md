# Specs

Each spec describes one business capability of the vending machine: its rules, examples, decisions and limits.
How to write, implement and change them is defined in [docs/rules/specs.md](../rules/specs.md).

## Index

| Spec | Title |
|------|-------|
| [0001](0001-insert-and-return-coins.md) | Insert and return coins |
| [0002](0002-buy-a-product.md) | Buy a product |
| [0003](0003-restock-the-machine.md) | Restock the machine |
| [0004](0004-show-the-products.md) | Show the products |
| [0005](0005-show-the-stock.md) | Show the stock |

## Glossary

The single source of the domain terms. Specs and code use them exactly as written here.

| Term           | Meaning                                                                           |
|----------------|-----------------------------------------------------------------------------------|
| Accepted coin  | A coin of a value that the machine takes                                          |
| Inserted money | The coins the current customer has put in and has not spent or got back yet       |
| Return coins   | To give the customer back the same coins they inserted, without buying anything   |
| Change         | The coins the machine gives back after a purchase when the customer paid too much |
| Product        | Something the machine sells, with its own price: Water, Juice or Soda             |
| Product stock  | The units of each product that the machine has left to sell                       |
| Coin stock     | The coins the machine owns. It does not include the inserted money                |
| Technician     | The person who restocks the machine                                               |
| Restock        | To set the product stock and the coin stock with SERVICE, replacing what was there |
