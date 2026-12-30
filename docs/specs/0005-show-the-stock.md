# 0005: Show the stock

- **Status:** `Implemented`

## Context

[`SERVICE`](0003-restock-the-machine.md) sets how much there is of each thing, but the technician cannot see what the machine has, neither before restocking it nor after. This spec defines `STOCK`, the action that shows it.

## Rules

1. `STOCK` is an action of the technician. It answers the title `PRODUCTS:` followed by the product stock, and then the title `COINS:` followed by the coin stock.
2. Each title, each product and each coin has its own line. The products and the coins are written as `NAME=QUANTITY`, with the same names as in [`SERVICE`](0003-restock-the-machine.md#rules). Those with no units or coins are shown with a zero.
3. The order is always the same: Water, Juice and Soda, and coins of 0.05, 0.10, 0.25 and 1.
4. **The stock is never shown while there is inserted money.** `STOCK` answers only `RETURN COINS FIRST` until the coins are returned or spent.
5. `STOCK` changes nothing.

## Examples

| #  | Given                                                                    | When                                                | Then                                                                                                          | Verified by |
|----|--------------------------------------------------------------------------|-----------------------------------------------------|---------------------------------------------------------------------------------------------------------------|-------------|
| E1 | A machine that has just started                                          | `STOCK`                                             | Answers nine lines: `PRODUCTS:`, `WATER=0`, `JUICE=0`, `SODA=0`, `COINS:`, `0.05=0`, `0.10=0`, `0.25=0` and `1=0` | `ShowStockHandlerTest`, `the-technician-looks-at-the-stock.txt` |
| E2 | A machine that has just started                                          | `SERVICE WATER=10 JUICE=8 0.10=15 0.25=12`, then `STOCK` | Answers nothing; then `PRODUCTS:`, `WATER=10`, `JUICE=8`, `SODA=0`, `COINS:`, `0.05=0`, `0.10=15`, `0.25=12` and `1=0` | `ShowStockHandlerTest` |
| E3 | 1 inserted; only 10 units of Water; the coin stock has only 15 of 0.10 and 12 of 0.25 | `GET-WATER`, then `STOCK`                        | Gives `WATER`, 0.25 and 0.10; then answers `PRODUCTS:`, `WATER=9`, `JUICE=0`, `SODA=0`, `COINS:`, `0.05=0`, `0.10=14`, `0.25=11` and `1=1` | `ShowStockHandlerTest`, `the-technician-looks-at-the-stock.txt` |
| E4 | A machine that has just started; 1 inserted                              | `STOCK`, then `RETURN-COIN`, then `STOCK`           | Answers `RETURN COINS FIRST`; then gives back 1; then answers the same as E1                                  | `ShowStockHandlerTest`, `VendingMachineConsoleCommandTest` |
| E5 | 10 units of Water                                                        | `STOCK`, then `STOCK`                               | Answers the same both times                                                                                   | `VendingMachineConsoleCommandTest` |
| E6 | 1 inserted; only 1 unit of Water; the coin stock is empty                | `GET-WATER`, then `RETURN-COIN`, then `STOCK`       | Answers `NO EXACT CHANGE`; then gives back 1; then answers `PRODUCTS:`, `WATER=1`, `JUICE=0`, `SODA=0`, `COINS:`, `0.05=0`, `0.10=0`, `0.25=0` and `1=0`, because [a rejected purchase changes nothing](0002-buy-a-product.md#rules) | `ShowStockHandlerTest` |

## Decisions

### D1: A separate action instead of an answer of SERVICE

- **Decision:** the technician asks for the stock with `STOCK`, whenever they need it.
- **Alternatives:** show the resulting stock after each `SERVICE`; do both.
- **Reasons:** `SERVICE` sets the total and does not add to it, so the technician needs to know what is left before restocking, not only after.
- **Consequences:** `SERVICE` still answers nothing, and checking a restock takes one more action.

### D2: Ask for the inserted coins to be returned first

- **Decision:** `STOCK` follows [the same criterion as `SERVICE`](0003-restock-the-machine.md#d4-ask-for-the-inserted-coins-to-be-returned-first).
- **Alternatives:** show the stock anyway, because looking changes nothing.
- **Reasons:** the technician does not work with the money of a customer inside the machine.
- **Consequences:** a forgotten coin costs the technician one more action.

### D3: One line for each thing, under a title

- **Decision:** the products and the coins go line by line, each group under its title.
- **Alternatives:** one line for the products and another for the coins; everything in one line.
- **Reasons:** it is easier to read, a zero stands out, and it matches [`PRODUCTS`](0004-show-the-products.md#d3-one-line-for-each-product). The titles say where one stock ends and the other begins.
- **Consequences:** the answer takes nine lines, and cannot be copied as it is into a `SERVICE`.

## Open questions

None.

## Out of scope

- Who can use `STOCK`. The console does not know who writes the actions, so a customer could also use it, as happens with `SERVICE`. Access control for the technician is outside the scope of this project: in a real machine, these actions would be restricted by physical access to the inside of the machine.
- The prices, which the technician cannot change. The customer sees them with [`PRODUCTS`](0004-show-the-products.md).
