# 0004: Show the products

- **Status:** `Implemented`

## Context

The customer cannot see what the machine sells or what it costs: they only find out that money is missing, or that a product is sold out, when they try to buy it. This spec defines `PRODUCTS`, the action that shows it beforehand.

## Rules

1. `PRODUCTS` answers one line for each product, always in this order: Water, Juice and Soda.
2. Each line has the name of the product and its [price](0002-buy-a-product.md#rules), written with two decimals.
3. When there are no units of a product in the product stock, its line ends with `(SOLD OUT)`. The machine never says how many units there are.
4. `PRODUCTS` changes nothing, and works the same with and without inserted money.

## Examples

| #  | Given                                                   | When                               | Then                                                                                       | Verified by |
|----|---------------------------------------------------------|------------------------------------|--------------------------------------------------------------------------------------------|-------------|
| E1 | There are units of every product                        | `PRODUCTS`                         | Answers three lines: `WATER 0.65`, `JUICE 1.00` and `SODA 1.50`                            | `ShowProductsHandlerTest`, `the-customer-looks-at-the-products.txt` |
| E2 | There are units of Water and Juice, but none of Soda    | `PRODUCTS`                         | Answers three lines: `WATER 0.65`, `JUICE 1.00` and `SODA 1.50 (SOLD OUT)`                   | `ShowProductsHandlerTest`, `VendingMachineConsoleCommandTest` |
| E3 | A machine that has just started                         | `PRODUCTS`                         | Answers three lines: `WATER 0.65 (SOLD OUT)`, `JUICE 1.00 (SOLD OUT)` and `SODA 1.50 (SOLD OUT)` | `ShowProductsHandlerTest`, `the-customer-looks-at-the-products.txt` |
| E4 | 1 and 0.25 inserted; there are units of every product   | `PRODUCTS`, then `RETURN-COIN`     | Answers the same as E1; then gives back 1 and 0.25                                         | `VendingMachineConsoleCommandTest` |
| E5 | 1 inserted; 1 unit of Juice                             | `GET-JUICE`, then `PRODUCTS`       | Gives `JUICE`; then the line of Juice is `JUICE 1.00 (SOLD OUT)`                             | `ShowProductsHandlerTest`, `the-customer-looks-at-the-products.txt` |

## Decisions

### D1: One action for the customer and another for the technician

- **Decision:** `PRODUCTS` shows what the customer can buy and its price. What is inside the machine is for the technician, in another spec.
- **Alternatives:** a `STOCK` action for the customer and a `FULLSTOCK` one for the technician; a single action for both.
- **Reasons:** they answer different questions. The customer wants to know what they can buy and what it costs, and should not see the coins of the machine.
- **Consequences:** the machine has two actions to look at it, each with its own content.

### D2: Show that a product is sold out, but not its units

- **Decision:** the customer sees whether a product is sold out, and nothing else about the stock.
- **Alternatives:** show the units that are left; show only the price.
- **Reasons:** it is what the sold out light of a real machine says, and it is enough to know if the product can be bought.
- **Consequences:** the customer does not know when a product is about to run out.

### D3: One line for each product

- **Decision:** each product has its own line.
- **Alternatives:** all the products in one line, separated by commas, like the other answers.
- **Reasons:** it is much easier to read.
- **Consequences:** it is the first action that answers more than one line.

## Open questions

None.

## Out of scope

- Whether the machine has the exact change for each product. The customer finds out when they buy, and always keeps their money.
- Showing the inserted money, which is not about the products.
