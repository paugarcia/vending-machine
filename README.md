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
| `RETURN-COIN`                   | Gives back all the money inserted so far                           |
| `GET-<PRODUCT>`                 | Sells the product and returns the change when too much was paid    |
| `SERVICE`                       | Lets a technician set the stock of products and the coins for change |

## Responses

- The product that was sold: `WATER`, `JUICE` or `SODA`.
- The change: coins of `0.05`, `0.10` or `0.25`.
- The returned coins: the same ones the customer inserted.
- `COIN NOT ACCEPTED`, `TOO MANY COINS`, `NO COIN INSERTED`, `PRODUCT SOLD OUT`, `NOT ENOUGH MONEY` or `NO EXACT CHANGE` when the action is not possible.
- `UNKNOWN ACTION` when the machine does not understand what was written.

## State

- **Products:** the selector, price and remaining units of each one.
- **Coin stock:** how many coins of each value the machine owns.
- **Inserted money:** what the current customer has put in.

## Examples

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

In a session, write one or more actions separated by commas and press Enter. Press Ctrl+D to leave; the machine then loses its coins.
Write the coins exactly as in the [actions](#actions): `1` is accepted and `1.00` is not.

The machine starts empty, and `SERVICE`, which restocks it, is still to come. Until then, every purchase in a session answers `PRODUCT SOLD OUT`, and the purchases in the [examples](#examples) need a machine that is already restocked.

Run `make help` to list every command. The same checks run in CI on every pull request.

## Contributing

The rules of the project are in [AGENTS.md](AGENTS.md).

## Use of AI

Developed with AI assistance (Claude). Specs, design decisions and final review are mine.
