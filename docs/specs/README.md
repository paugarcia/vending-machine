# Specs

Each spec describes one business capability of the vending machine: its rules, examples, decisions and limits.
How to write, implement and change them is defined in [docs/rules/specs.md](../rules/specs.md).

## Index

| Spec | Title |
|------|-------|
| [0001](0001-insert-and-return-coins.md) | Insert and return coins |
| [0002](0002-buy-a-product.md) | Buy a product |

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
