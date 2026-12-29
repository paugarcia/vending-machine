# 0002: Buy a product

- **Status:** `Implemented`

## Context

The customer can already [insert coins and get them back](0001-insert-and-return-coins.md), but cannot spend them. This spec defines the purchase: when the machine sells a product, which change it gives, and what happens to the coins.

## Rules

1. The machine sells three products: Water at 0.65 with `GET-WATER`, Juice at 1.00 with `GET-JUICE`, and Soda at 1.50 with `GET-SODA`.
2. The machine starts with no products and no coins in stock.
3. Before selling, the machine checks these conditions in this order, and answers only the first one that fails:
   1. There is at least one unit of the product in the product stock. If not, it answers `PRODUCT SOLD OUT`.
   2. The inserted money is at least the price. If not, it answers `NOT ENOUGH MONEY`.
   3. The coin stock can give the exact change, when there is any to give. If not, it answers `NO EXACT CHANGE`.
4. When a condition fails, nothing changes: the inserted money, the product stock and the coin stock stay as they were.
5. When every condition is met, the machine gives one unit of the product, followed by the change in the same answer. If the customer paid the exact price, it gives only the product.
6. The change is made only of coins of 0.05, 0.10 and 0.25 that were in the coin stock before the purchase. The coins inserted for a purchase are never used for its own change.
7. Of all the combinations that give the exact change, the machine gives the one with the fewest coins, from the largest to the smallest.
8. After a sale, the product and the change leave the stock, all the inserted coins, including those of 1, join the coin stock, and the inserted money is zero.
9. `GET-` followed by anything other than the name of a product, written exactly as in rule 1, answers `PRODUCT NOT FOUND` and changes nothing.

## Examples

Unless the example says otherwise, there are units of every product and the coin stock has 10 coins each of 0.05, 0.10 and 0.25.

| #   | Given                                                                 | When                                                  | Then                                                                                                 | Verified by |
|-----|-----------------------------------------------------------------------|-------------------------------------------------------|------------------------------------------------------------------------------------------------------|-------------|
| E1  | 1, 0.25 and 0.25 inserted                                             | `GET-SODA`                                            | Gives `SODA` and no change; the inserted money is 0                                                  | `VendingMachineSaleTest`, `VendingMachineConsoleCommandTest`, `the-customer-buys-a-product.txt` |
| E2  | 1 inserted                                                            | `GET-WATER`                                           | Gives `WATER`, 0.25 and 0.10                                                                         | `VendingMachineSaleTest`, `BuyProductHandlerTest`, `VendingMachineConsoleCommandTest`, `the-customer-buys-a-product.txt` |
| E3  | 1 inserted; 5 units of Water                                          | `GET-WATER`                                           | 4 units of Water are left; the coin stock has 10 of 0.05, 9 of 0.10, 9 of 0.25 and 1 of 1            | `VendingMachineSaleTest` |
| E4  | 1 inserted                                                            | `GET-JUICE`, then `RETURN-COIN`                       | Gives `JUICE`; then answers `NO COIN INSERTED`                                                       | `VendingMachineSaleTest` |
| E5  | A machine that has just started; 1 inserted                           | `GET-WATER`                                           | Answers `PRODUCT SOLD OUT`; the inserted money is 1                                                  | `VendingMachineSaleTest`, `the-product-is-sold-out.txt` |
| E6  | 1 inserted                                                            | `GET-SODA`, then insert 0.25 and 0.25, then `GET-SODA` | Answers `NOT ENOUGH MONEY`; then gives `SODA`                                                       | `VendingMachineSaleTest`, `there-is-not-enough-money.txt` |
| E7  | No inserted money                                                     | `GET-WATER`                                           | Answers `NOT ENOUGH MONEY`                                                                           | `VendingMachineSaleTest` |
| E8  | 1 inserted; the coin stock is empty                                   | `GET-WATER`, then `RETURN-COIN`                       | Answers `NO EXACT CHANGE`; then gives back 1                                                         | `VendingMachineSaleTest`, `there-is-no-exact-change.txt` |
| E9  | No units of Soda; 1 inserted                                          | `GET-SODA`                                            | Answers `PRODUCT SOLD OUT`, not `NOT ENOUGH MONEY`                                                   | `VendingMachineSaleTest` |
| E10 | 1, 0.25 and 0.05 inserted; the coin stock has 1 of 0.25 and 3 of 0.10 | `GET-JUICE`                                           | Gives `JUICE`, 0.10, 0.10 and 0.10                                                                   | `VendingMachineSaleTest`, `CoinStockTest` |
| E11 | 1 and 0.25 inserted; the coin stock is empty                          | `GET-JUICE`                                           | Answers `NO EXACT CHANGE`, although 0.25 is among the inserted coins; the inserted money is 1.25     | `VendingMachineSaleTest` |
| E12 | 1 and 0.25 inserted; the coin stock is empty                          | `RETURN-COIN`, then insert four coins of 0.25 and `GET-JUICE`, then insert 1 and 0.25 and `GET-JUICE` | Gives back 1 and 0.25; then gives `JUICE`; then gives `JUICE` and 0.25 | `VendingMachineSaleTest` |
| E13 | 1 and 1 inserted; the coin stock has 1 of 1, 5 of 0.25 and 1 of 0.10  | `GET-WATER`                                           | Gives `WATER`, five coins of 0.25 and 0.10, and not the coin of 1                                    | `VendingMachineSaleTest` |
| E14 | 0.25, 0.25, 0.10 and 0.05 inserted; the coin stock is empty           | `GET-WATER`                                           | Gives `WATER` and no change: the exact price needs no coins in stock                                 | `VendingMachineSaleTest` |
| E15 | 1 inserted; 5 units of Soda                                           | `GET-SODA`                                            | Answers `NOT ENOUGH MONEY`; 5 units of Soda are left, the coin stock still has 10 coins each of 0.05, 0.10 and 0.25, and the inserted money is 1 | `VendingMachineSaleTest`, `VendingMachineConsoleCommandTest` |
| E16 | 1 inserted                                                            | `GET-TEA`, then `RETURN-COIN`                         | Answers `PRODUCT NOT FOUND`; then gives back 1                                                       | `BuyProductHandlerTest`, `VendingMachineConsoleCommandTest`, `the-product-does-not-exist.txt` |
| E17 | 1 inserted; there are units of Water                                  | `GET-water`                                           | Answers `PRODUCT NOT FOUND`                                                                          | `ProductTest`, `VendingMachineConsoleCommandTest` |

## Decisions

### D1: Check everything before changing anything

- **Decision:** the machine checks the product, the money and the change first, and only then sells.
- **Alternatives:** check only the money and the change; check each thing as the purchase goes on.
- **Reasons:** a purchase happens completely or not at all, so the customer never pays without getting the product and the right change.
- **Consequences:** the change has to be worked out before giving the product.

### D2: Check the product first, then the money, then the change

- **Decision:** when several conditions fail, the customer gets the answer about the product before the one about the money.
- **Alternatives:** check the money first.
- **Reasons:** otherwise the customer could insert the missing coins only to find out that the product is sold out.
- **Consequences:** a customer with no inserted money can also find out that a product is sold out.

### D3: Give the change with the product

- **Decision:** the change comes out with the product, without another action.
- **Alternatives:** a `RETURN-AMOUNT-CHANGE` action to ask for it.
- **Reasons:** the customer always wants their change, and a separate action would need rules for when they forget it.
- **Consequences:** the customer cannot leave the change in the machine to buy something else; they have to insert it again.

### D4: Keep the inserted money when a purchase is rejected

- **Decision:** the coins stay inserted after a rejected purchase.
- **Alternatives:** give them back automatically with the answer.
- **Reasons:** the customer can insert what is missing or choose another product without starting again, and `RETURN-COIN` already gives the coins back.
- **Consequences:** a customer who gives up has to ask for their coins.

### D5: Do not use the inserted coins for their own change

- **Decision:** the coins of a purchase join the coin stock after the change is given, so they only serve for later purchases.
- **Alternatives:** add them to the coin stock first and use them for the change.
- **Reasons:** it is the order the user defined for the purchase: first the product and the change, with coins from the stock, and then the inserted coins are stored.
- **Consequences:** the machine sometimes answers `NO EXACT CHANGE` when one of the inserted coins would have been enough, as in E11.

### D6: Give the fewest coins that make the exact change

- **Decision:** the machine looks at the coins it has and gives the exact change with the fewest coins.
- **Alternatives:** always take the largest coin that fits; spend as few coins of 0.05 as possible.
- **Reasons:** taking the largest coin first fails when there is a solution: for 0.30 with one coin of 0.25 and three of 0.10, it takes 0.25 and cannot give the other 0.05. Few coins are also more convenient for the customer. With coins of 0.05, 0.10 and 0.25 two different combinations never tie for the fewest, so the result is always clear.
- **Consequences:** the machine does not save small coins for later. If other coins are used for the change, ties may appear and need a rule.

### D7: Start empty

- **Decision:** a new machine works, but has no products and no coins until a technician restocks it.
- **Alternatives:** start with 10 units of each product and 10 coins of each value for change; start with 5 units and 20 coins.
- **Reasons:** it is closest to a real machine, which exists and works before anyone fills it for the first time.
- **Consequences:** every purchase in a new session answers `PRODUCT SOLD OUT` until a technician [restocks the machine](0003-restock-the-machine.md) with `SERVICE`.

### D8: Say that the product does not exist

- **Decision:** asking for a product that the machine does not sell answers `PRODUCT NOT FOUND`.
- **Alternatives:** answer `UNKNOWN ACTION`, as with any other text that the machine does not understand.
- **Reasons:** the customer knows that the action exists and that the mistake is in the product.
- **Consequences:** the machine has one more answer.

## Open questions

None.

## Out of scope

- Restocking the products and the coins with `SERVICE`, including the first time. It is another capability, defined in [spec 0003](0003-restock-the-machine.md).
- A limit to the coins the coin stock can hold. It grows with each sale, and we will decide on a limit if it is ever needed.
- A special behaviour when every product is sold out, such as rejecting coins. Each purchase already answers `PRODUCT SOLD OUT`, and `RETURN-COIN` gives the coins back.
