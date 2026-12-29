# 0003: Restock the machine

- **Status:** `Implemented`

## Context

The machine [starts empty](0002-buy-a-product.md#d7-start-empty), so nobody can buy anything until someone fills it. This spec defines `SERVICE`, the action a technician uses to restock the products and the coins, both the first time and whenever they run out. Restocking the machine and serving a customer never overlap: the technician starts only when no customer money is left inside.

## Rules

1. `SERVICE` is followed by one or more quantities separated by spaces, [commas](#d9-accept-commas-between-the-quantities) or both, each written as `NAME=QUANTITY`. The name is a product (`WATER`, `JUICE` or `SODA`) or the value of an accepted coin (`0.05`, `0.10`, `0.25` or `1`). The name is written exactly as listed here, so `water` and `1.00` are not valid. The quantity is written only with one or more digits from 0 to 9, without signs or decimals, and is at most 999.
2. `SERVICE` sets the product stock and the coin stock to the given quantities. It does not add them to what was there.
3. A product or a coin that is not mentioned keeps the stock it had.
4. **The machine is never restocked while there is inserted money.** `SERVICE` answers `RETURN COINS FIRST` and changes nothing until the coins are returned or spent.
5. When `SERVICE` restocks the machine, it answers nothing.
6. `SERVICE` is not valid when it has no quantities, repeats a name, or has a name or a quantity that is not written as rule 1 says. The machine then answers `SERVICE NOT VALID` and changes nothing: it sets none of the quantities, not even the correct ones.
7. A `SERVICE` that is badly written, because a quantity is not `NAME=QUANTITY` with only digits or a name is repeated, answers `SERVICE NOT VALID` even when there is inserted money. When it is well written, the inserted money is checked before anything else: with no quantities, a name that does not exist or a quantity over 999, it answers only `RETURN COINS FIRST`.
8. A comma also separates actions, so what follows it is one more quantity of the `SERVICE` just before it only when it has an `=` and is not another `SERVICE`. Anything else is the next action.

## Examples

| #   | Given                                                                          | When                                                                       | Then                                                                                        | Verified by |
|-----|--------------------------------------------------------------------------------|----------------------------------------------------------------------------|---------------------------------------------------------------------------------------------|-------------|
| E1  | A machine that has just started                                                | `SERVICE WATER=10 JUICE=8 SODA=6 0.05=20 0.10=15 0.25=12 1=2`              | No answer; there are 10 units of Water, 8 of Juice and 6 of Soda, and the coin stock has 20 of 0.05, 15 of 0.10, 12 of 0.25 and 2 of 1 | `VendingMachineRestockTest` |
| E2  | A machine that has just started                                                | `SERVICE WATER=10 0.10=20 0.25=20`, then insert 1 and `GET-WATER`          | No answer; then gives `WATER`, 0.25 and 0.10                                                | `VendingMachineRestockTest`, `VendingMachineConsoleCommandTest` |
| E3  | 3 units of Water                                                               | `SERVICE WATER=10`                                                         | There are 10 units of Water, not 13                                                         | `VendingMachineRestockTest` |
| E4  | 10 units of Water; the coin stock has 5 of 0.25                                | `SERVICE WATER=4 0.25=0`                                                   | There are 4 units of Water, and the coin stock has no coins of 0.25                         | `VendingMachineRestockTest` |
| E5  | 5 units of each product; the coin stock has 10 coins of each value             | `SERVICE WATER=8`                                                          | There are 8 units of Water, 5 of Juice and 5 of Soda; the coin stock still has 10 coins of each value | `VendingMachineRestockTest` |
| E6  | The coin stock has 7 of 1                                                      | `SERVICE 1=0`                                                              | The coin stock has no coins of 1                                                            | `VendingMachineRestockTest` |
| E7  | 1 and 0.10 inserted; 5 units of Water                                          | `SERVICE WATER=10`, then `RETURN-COIN`                                     | Answers `RETURN COINS FIRST`, and there are still 5 units of Water; then gives back 1 and 0.10 | `VendingMachineRestockTest` |
| E8  | A machine that has just started; 1 inserted                                    | `GET-WATER`, then `RETURN-COIN`, then `SERVICE WATER=10 0.10=20 0.25=20`, then insert 1 and `GET-WATER` | Answers `PRODUCT SOLD OUT`; then gives back 1; then answers nothing; then gives `WATER`, 0.25 and 0.10 | `VendingMachineRestockTest`, `the-technician-restocks-the-machine.txt` |
| E9  | 1 inserted; there is Water; the coin stock is empty                            | `GET-WATER`, then `SERVICE 0.10=20 0.25=20`                                | Answers `NO EXACT CHANGE`; then answers `RETURN COINS FIRST`, and the coin stock is still empty | `VendingMachineRestockTest` |
| E10 | 1 inserted; 1 unit of Water; the coin stock has 1 of 0.10 and 1 of 0.25        | `GET-WATER`, then `SERVICE WATER=10`                                       | Gives `WATER`, 0.25 and 0.10; then answers nothing, and there are 10 units of Water         | `VendingMachineRestockTest` |
| E11 | 5 units of Water                                                               | `SERVICE WATER=10 TEA=5`                                                   | Answers `SERVICE NOT VALID`; there are still 5 units of Water                               | `VendingMachineRestockTest` |
| E12 | A machine that has just started                                                | `SERVICE 0.50=10`                                                          | Answers `SERVICE NOT VALID`                                                                 | `VendingMachineRestockTest` |
| E13 | A machine that has just started                                                | `SERVICE WATER=-1`                                                         | Answers `SERVICE NOT VALID`                                                                 | `VendingMachineRestockTest`, `VendingMachineConsoleCommandTest` |
| E14 | A machine that has just started                                                | `SERVICE WATER=2.5`                                                        | Answers `SERVICE NOT VALID`                                                                 | `VendingMachineConsoleCommandTest` |
| E15 | A machine that has just started                                                | `SERVICE`                                                                  | Answers `SERVICE NOT VALID`                                                                 | `VendingMachineRestockTest`, `VendingMachineConsoleCommandTest` |
| E16 | A machine that has just started                                                | `SERVICE WATER=5 WATER=10`                                                 | Answers `SERVICE NOT VALID`; there are no units of Water                                    | `VendingMachineConsoleCommandTest`, `the-restock-is-not-valid.txt` |
| E17 | 1 inserted                                                                     | `SERVICE`                                                                  | Answers `RETURN COINS FIRST`, not `SERVICE NOT VALID`; the inserted money is 1              | `VendingMachineRestockTest`, `VendingMachineConsoleCommandTest` |
| E18 | A machine that has just started; 1 inserted                                    | `SERVICE WATER=10`, then `RETURN-COIN`, then `SERVICE WATER=10`            | Answers `RETURN COINS FIRST`; then gives back 1; then answers nothing, and there are 10 units of Water | `VendingMachineRestockTest`, `the-technician-has-to-return-the-coins-first.txt` |
| E19 | A machine that has just started                                                | `SERVICE WATER=+10`                                                        | Answers `SERVICE NOT VALID`                                                                 | `VendingMachineConsoleCommandTest` |
| E20 | A machine that has just started                                                | `SERVICE WATER=10.0`                                                       | Answers `SERVICE NOT VALID`                                                                 | `VendingMachineConsoleCommandTest` |
| E21 | A machine that has just started                                                | `SERVICE water=10`                                                         | Answers `SERVICE NOT VALID`                                                                 | `VendingMachineRestockTest` |
| E22 | A machine that has just started                                                | `SERVICE 1.00=10`                                                          | Answers `SERVICE NOT VALID`                                                                 | `VendingMachineRestockTest` |
| E23 | 5 units of Water; the coin stock has 10 of 0.25                                | `SERVICE WATER=10 0.25=20 0.50=5`                                          | Answers `SERVICE NOT VALID`; there are still 5 units of Water and 10 coins of 0.25          | `VendingMachineRestockTest` |
| E24 | A machine that has just started                                                | `SERVICE WATER=999 0.25=999`                                               | No answer; there are 999 units of Water, and the coin stock has 999 of 0.25                 | `VendingMachineRestockTest` |
| E25 | 5 units of Water                                                               | `SERVICE WATER=1000`                                                       | Answers `SERVICE NOT VALID`; there are still 5 units of Water                               | `VendingMachineRestockTest` |
| E26 | A machine that has just started                                                | `SERVICE WATER=1, 0.25=1 0.10=1`, then insert 1 and `GET-WATER`            | No answer; then gives `WATER`, 0.25 and 0.10                                                | `VendingMachineConsoleCommandTest` |
| E27 | A machine that has just started                                                | `SERVICE JUICE=1, WATER=x`, then insert 1 and `GET-JUICE`                  | Answers `SERVICE NOT VALID`; then answers `PRODUCT SOLD OUT`, because the Juice was not set either | `VendingMachineConsoleCommandTest` |
| E28 | A machine that has just started                                                | `SERVICE JUICE=0, SERVICE JUICE=1, 1, GET-JUICE`                           | They are four actions: it answers nothing until it gives `JUICE`                            | `VendingMachineConsoleCommandTest` |
| E29 | A machine that has just started                                                | `1, WATER=1, RETURN-COIN`                                                  | They are three actions: answers `UNKNOWN ACTION`; then gives back 1                         | `VendingMachineConsoleCommandTest` |
| E30 | 1 inserted                                                                     | `SERVICE WATER=x`, then `RETURN-COIN`                                      | Answers `SERVICE NOT VALID`, not `RETURN COINS FIRST`; then gives back 1                    | `VendingMachineConsoleCommandTest` |
| E31 | 1 inserted                                                                     | `SERVICE TEA=5`, then `RETURN-COIN`                                        | Answers `RETURN COINS FIRST`, not `SERVICE NOT VALID`; then gives back 1                    | `VendingMachineRestockTest`, `VendingMachineConsoleCommandTest` |

## Decisions

### D1: Write the quantities in the action

- **Decision:** the technician says how much there is of each thing, in a single action.
- **Alternatives:** a fixed restock, always with the same quantities; one action for the products and another for the coins.
- **Reasons:** the technician can leave the machine in any state, such as one without coins for the change, which a fixed restock would make hard to reach.
- **Consequences:** `SERVICE` is the longest action to write, and the only one that needs data.

### D2: Set the stock instead of adding to it

- **Decision:** a quantity is what the machine has after `SERVICE`.
- **Alternatives:** add the quantity to what was there.
- **Reasons:** the technician can also take out units and coins or correct a mistake, and repeating the same `SERVICE` changes nothing.
- **Consequences:** to refill, the technician has to say the total and not what they put in.

### D3: Leave alone what is not mentioned

- **Decision:** only the products and the coins that are mentioned change.
- **Alternatives:** set the rest to zero; require every product and coin.
- **Reasons:** refilling one product is short to write, and nothing is emptied by an oversight.
- **Consequences:** to empty something, the technician has to say so with a zero.

### D4: Ask for the inserted coins to be returned first

- **Decision:** `SERVICE` does not start while there is inserted money, and reminds the technician to return it with `RETURN-COIN`.
- **Alternatives:** leave the inserted money as it was and restock the machine; give the coins back automatically and then restock it.
- **Reasons:** it is what we would expect from a real machine: nobody opens it with the money of a customer halfway through. Each action also keeps doing one thing: `RETURN-COIN` returns and `SERVICE` restocks.
- **Consequences:** a forgotten coin costs the technician one more action, and the machine has one more answer. After a purchase there is nothing to return, because [the change comes out with the product](0002-buy-a-product.md#d3-give-the-change-with-the-product).

### D5: Restock any accepted coin, also those of 1

- **Decision:** the technician can set the coins of 1, although they are never given as change.
- **Alternatives:** accept only the coins used for the change.
- **Reasons:** the coins of 1 pile up with the sales, and the technician needs a way to take them out.
- **Consequences:** restocking coins of 1 is possible but does not help to give change.

### D6: Answer nothing when the restock goes well

- **Decision:** for now, a correct `SERVICE` has no answer of its own.
- **Alternatives:** a fixed message; the resulting stock.
- **Reasons:** it follows [the same criterion as an accepted coin](0001-insert-and-return-coins.md#d3-no-answer-when-a-coin-is-accepted): the machine only speaks when it gives something back or something is wrong.
- **Consequences:** the technician does not see what the machine has after restocking it.

### D7: Reject the whole action when something is wrong

- **Decision:** one incorrect quantity rejects all of them, with the answer `SERVICE NOT VALID`.
- **Alternatives:** set the correct ones; answer `UNKNOWN ACTION`.
- **Reasons:** the technician never has to guess what was set, and knows that the action exists but its data is wrong.
- **Consequences:** the answer does not say which quantity is wrong.

### D8: Accept quantities up to 999

- **Decision:** each quantity of a restock is at most 999, and a larger one is not valid.
- **Alternatives:** no maximum.
- **Reasons:** no real machine holds an unlimited quantity, and a number that is too large is most likely a mistake when writing it.
- **Consequences:** the maximum applies only to what the technician writes. The coins of the sales still join the coin stock when it already has 999 of a value.

### D9: Accept commas between the quantities

- **Decision:** the quantities can be separated by spaces, commas or both.
- **Alternatives:** only spaces, answering `SERVICE NOT VALID` when there is a comma; a separator of their own, such as `;`; take everything after `SERVICE` as quantities.
- **Reasons:** the actions are separated by commas, so it is easy to write one between the quantities by mistake. The machine then restocked only what was before the comma and answered `UNKNOWN ACTION` to the rest, which looked as if nothing had been set. Another separator would not prevent that mistake, and taking everything after `SERVICE` would not let the technician write another action in the same line.
- **Consequences:** the comma has two uses. A quantity without its `=`, as in `SERVICE WATER=5, JUICE 5`, is still read as another action, so the Water is set.

### D10: Reject what is badly written before looking at the inserted money

- **Decision:** a `SERVICE` that cannot be read answers `SERVICE NOT VALID`, whether there is inserted money or not.
- **Alternatives:** check the inserted money first in every case, as the machine did before.
- **Reasons:** what cannot be read is not a restock yet, so there is nothing to check against the state of the machine. Reading what is written and deciding if the machine can be restocked are different steps.
- **Consequences:** a technician who makes a mistake with inserted money corrects it first, and only then finds out that the coins have to be returned.

## Open questions

None.

## Out of scope

- Showing the resulting stock after `SERVICE`. It would help the technician, and we leave it for a later iteration.
- Who can use `SERVICE`. Anyone who can write actions can restock the machine.
- A limit to the coins that the coin stock can hold after the sales, as in [spec 0002](0002-buy-a-product.md#out-of-scope).
- Changing the prices or the products that the machine sells.
