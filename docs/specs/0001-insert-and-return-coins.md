# 0001: Insert and return coins

- **Status:** `Implemented`

## Context

Before buying anything, the customer has to put money in the machine, and can change their mind and get it back. This is the first step of every purchase, so we define it before the purchase itself.

## Rules

1. The machine accepts coins of 0.05, 0.10, 0.25 and 1.
2. Each accepted coin is added to the inserted money, and the machine answers nothing.
3. Any other coin is rejected: the machine does not keep it, answers `COIN NOT ACCEPTED`, and leaves the inserted money as it was.
4. `RETURN-COIN` gives back the same coins the customer inserted, including coins of 1, in the order they were inserted, and leaves the inserted money at zero.
5. If there is no inserted money, `RETURN-COIN` gives back no coins and answers `NO COIN INSERTED`.
6. The machine holds up to 30 inserted coins. Once it has 30, a coin that would otherwise be accepted is rejected: the machine does not keep it, answers `TOO MANY COINS`, and leaves the inserted money as it was.

## Examples

| #   | Given                             | When                     | Then                                                              | Verified by                                                   |
|-----|-----------------------------------|--------------------------|-------------------------------------------------------------------|---------------------------------------------------------------|
| E1  | No inserted money                 | Insert 0.05              | The inserted money is 0.05; no answer                             | `VendingMachineTest`, `VendingMachineConsoleCommandTest`      |
| E2  | No inserted money                 | Insert 1, 0.25 and 0.10  | The inserted money is 1.35; no answer                             | `VendingMachineTest`, `VendingMachineConsoleCommandTest`      |
| E3  | 0.25 inserted                     | Insert 0.50              | Answers `COIN NOT ACCEPTED`; the inserted money is 0.25           | `InsertCoinHandlerTest`, `the-coin-is-not-accepted.txt`       |
| E4  | 0.10 and 0.10 inserted            | `RETURN-COIN`            | Gives back 0.10 and 0.10; the inserted money is 0                 | `VendingMachineTest`, `the-customer-changes-their-mind.txt`   |
| E5  | 1 inserted                        | `RETURN-COIN`            | Gives back 1; the inserted money is 0                             | `VendingMachineTest`                                          |
| E6  | No inserted money                 | `RETURN-COIN`            | Gives back no coins and answers `NO COIN INSERTED`                | `VendingMachineTest`, `there-is-nothing-to-return.txt`        |
| E7  | 0.10 inserted and then given back | `RETURN-COIN`            | Gives back no coins and answers `NO COIN INSERTED`                | `VendingMachineTest`                                          |
| E8  | 1, 0.25 and 0.10 inserted         | `RETURN-COIN`            | Gives back 1, 0.25 and 0.10, in that order                        | `VendingMachineTest`                                          |
| E9  | 29 coins of 0.05 inserted         | Insert 0.05              | The inserted money is 1.50; no answer                             | `VendingMachineTest`                                          |
| E10 | 30 coins of 0.05 inserted         | Insert 0.05              | Answers `TOO MANY COINS`; the inserted money is 1.50              | `VendingMachineTest`, `the-machine-is-full-of-coins.txt`      |
| E11 | 30 coins of 0.05 inserted         | Insert 0.50              | Answers `COIN NOT ACCEPTED`; the inserted money is 1.50           | `InsertCoinHandlerTest`                                       |

## Decisions

### D1: Give back the same coins, not the same amount

- **Decision:** `RETURN-COIN` gives back exactly the coins that were inserted.
- **Alternatives:** give back the same amount in coins of 0.05, 0.10 and 0.25.
- **Reasons:** returning the money and giving change after a purchase are different things. The limit to 0.05, 0.10 and 0.25 only makes sense for the change.
- **Consequences:** the machine has to remember each inserted coin and its order, not just the total.

### D2: Say so when there is nothing to return

- **Decision:** `RETURN-COIN` without inserted money answers with a standard message.
- **Alternatives:** give back nothing and say nothing.
- **Reasons:** the customer knows that the machine has understood the action.
- **Consequences:** the machine has one more answer besides products and coins.

### D3: No answer when a coin is accepted

- **Decision:** the machine answers nothing when it accepts a coin.
- **Alternatives:** show the inserted money after each coin.
- **Reasons:** the machine only speaks when it gives something back or something is wrong.
- **Consequences:** the customer does not see how much they have inserted.

### D4: A limit of 30 inserted coins

- **Decision:** the machine holds up to 30 inserted coins at a time.
- **Alternatives:** no limit; a limit of 25 coins.
- **Reasons:** a machine cannot take coins forever. With 30, any product can be paid for with any accepted coins, because the most expensive one, Soda at 1.50, takes 30 coins of 0.05. With 25 it could not.
- **Consequences:** the limit has to be reviewed if a product costs more than 1.50 or a smaller coin is accepted.

## Open questions

None.

## Out of scope

- Buying a product and what happens to the money afterwards. Once the customer buys something, the inserted coins are spent and `RETURN-COIN` can no longer give them back. What is left over is change, and the purchase spec will define how it is given and with which coins.
- The stock and the coins for change that a technician sets with `SERVICE`.
