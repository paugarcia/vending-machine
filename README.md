# Vending Machine

A model of a vending machine and the state it keeps while it operates: customers insert
coins, pick a product and receive it together with their change.

## Products

| Product | Selector    | Price |
|---------|-------------|-------|
| Water   | `GET-WATER` | 0.65  |
| Juice   | `GET-JUICE` | 1.00  |
| Soda    | `GET-SODA`  | 1.50  |

## Actions

| Action                          | Effect                                                             |
|---------------------------------|--------------------------------------------------------------------|
| `0.05`, `0.10`, `0.25`, `1`     | Inserts a coin of that value                                       |
| `PRODUCTS`                      | Shows the price of each product and whether it is sold out         |
| `RETURN-COIN`                   | Gives back all the money inserted so far                           |
| `GET-<PRODUCT>`                 | Sells the product and returns the change when too much was paid    |
| `SERVICE NAME=QUANTITY`         | Lets a technician set the stock of one or more products and coins, separated by spaces or commas |
| `STOCK`                         | Shows a technician the units of each product and the coins the machine has |

## Responses

- The product that was sold: `WATER`, `JUICE` or `SODA`.
- The products: one line for each, such as `WATER 0.65` or `SODA 1.50 (SOLD OUT)`.
- The stock: the title `PRODUCTS:` and one line for each product, such as `WATER=10`, and then the title `COINS:` and one line for each coin, such as `0.25=20`.
- The change: coins of `0.05`, `0.10` or `0.25`.
- The returned coins: the same ones the customer inserted.
- `COIN NOT ACCEPTED`, `TOO MANY COINS`, `NO COIN INSERTED`, `PRODUCT NOT FOUND`, `PRODUCT SOLD OUT`, `NOT ENOUGH MONEY`, `NO EXACT CHANGE`, `RETURN COINS FIRST` or `SERVICE NOT VALID` when the action is not possible.
- `UNKNOWN ACTION` when the machine does not understand what was written.

## State

- **Products:** the selector, price and remaining units of each one.
- **Coin stock:** how many coins of each value the machine owns.
- **Inserted money:** what the current customer has put in.

## Examples

Restocking the machine, which starts empty and answers nothing when the restock is correct:

```
SERVICE WATER=10 JUICE=10 SODA=10 0.05=20 0.10=20 0.25=20
```

The examples below need a machine stocked like this one.

Looking at the products:

```
PRODUCTS
-> WATER 0.65
-> JUICE 1.00
-> SODA 1.50
```

Paying the exact price:

```
1, 0.25, 0.25, GET-SODA
-> SODA
```

Changing your mind:

```
0.10, 0.10, RETURN-COIN
-> 0.10, 0.10
```

Paying more than the price:

```
1, GET-WATER
-> WATER, 0.25, 0.10
```

## Requirements

- [Docker](https://docs.docker.com/get-docker/) with Docker Compose v2
- GNU Make

PHP and Composer are not needed: every command runs in a container.

## Getting started

```bash
make build     # build the Docker image
make install   # install the dependencies
make qa        # check the code style, analyse the code and run the tests
make run       # start a session with the machine
```

In a session, write one or more actions separated by commas and press Enter. Press Ctrl+D to leave; the machine then loses its products and its coins.
Write the coins exactly as in the [actions](#actions): `1` is accepted and `1.00` is not.
Use a point for the decimals, never a comma. The comma separates actions, so `1,00` inserts a coin of 1 and then answers `COIN NOT ACCEPTED` to the `00`. `RETURN-COIN` gives the coin back.

Every session starts with an empty machine, so every purchase answers `PRODUCT SOLD OUT` until you restock it with `SERVICE`, as in the [examples](#examples). `SERVICE` sets the quantities instead of adding to them, accepts up to 999 of each product and coin, and only works when there is no inserted money. `STOCK` shows what the machine has, also only when there is no inserted money.

Run `make help` to list every command. The same checks run in CI on every pull request.

## Contributing

The rules of the project are in [AGENTS.md](AGENTS.md).

## Use of AI

Developed with AI assistance (Claude). Specs, design decisions and final review are mine.
