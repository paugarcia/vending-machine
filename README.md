# Vending Machine

[![CI](https://github.com/paugarcia/vending-machine/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/paugarcia/vending-machine/actions/workflows/ci.yml)

A command-line vending machine built with PHP 8.5 and Symfony Console.

**[Getting started](#getting-started) · [Usage](#usage) · [Examples](#examples) · [Architecture](#architecture) · [Testing](#testing) · [Documentation](#documentation)**

## Getting started

You need [Docker](https://docs.docker.com/get-docker/) with Docker Compose v2 and GNU Make. PHP and Composer run inside the container.

```bash
git clone https://github.com/paugarcia/vending-machine.git
cd vending-machine
make build
make install
make run
```

Every session starts empty. Paste these two lines into the machine to stock it and buy water.

```text
SERVICE WATER=2 JUICE=1 SODA=1 0.25=1 0.10=1
1, GET-WATER
```

Only the purchase produces output.

```text
-> WATER, 0.25, 0.10
```

Keep the session open to try the [examples](#examples). Press Ctrl+D to exit and discard the session.

## Usage

Enter one action per line or separate several actions with commas. Use a decimal point and enter coins exactly as listed.

| Product | Selector | Price |
| --- | --- | ---: |
| Water | `GET-WATER` | 0.65 |
| Juice | `GET-JUICE` | 1.00 |
| Soda | `GET-SODA` | 1.50 |

| Action | Effect |
| --- | --- |
| `0.05`, `0.10`, `0.25`, `1` | Insert a coin |
| `PRODUCTS` | Show prices and mark sold-out products |
| `GET-<PRODUCT>` | Buy a product and collect any change |
| `RETURN-COIN` | Get back the same coins you inserted |
| `SERVICE NAME=QUANTITY` | Set one or more product or coin quantities, separated by spaces or commas |
| `STOCK` | Show the remaining units of each product and the number of coins of each value |

`SERVICE` replaces only the quantities you specify (0–999 each). If you have money in the machine, `SERVICE` and `STOCK` return `RETURN COINS FIRST`. Complete a purchase or use `RETURN-COIN` before trying again.

## Examples

Try these in order after the first purchase, which used the last coins available for change.

| Action | Input | Output |
| --- | --- | --- |
| Try to buy another water | `1, GET-WATER` | `NO EXACT CHANGE` |
| Recover your payment | `RETURN-COIN` | `1` |
| Pay the exact price | `1, 0.25, 0.25, GET-SODA` | `SODA` |
| Cancel a payment | `0.10, 0.10, RETURN-COIN` | `0.10, 0.10` |

## Architecture

- **Hexagonal architecture** keeps the business rules independent of the console and storage.
- The [**VendingMachine aggregate**](src/Domain/VendingMachine.php) checks stock, payment and change before completing a sale. If any check fails, the machine's state remains unchanged.
- **Symfony Console** handles input and output. An in-memory repository stores the machine's state until the session ends.

More details → [Architecture, design decisions and trade-offs](docs/architecture.md)

## Testing

`make qa` runs the same style checks, static analysis and tests as CI on every pull request. Run `make help` for all commands.

| Command | What it checks |
| --- | --- |
| `make test` | Unit, integration and acceptance tests with PHPUnit |
| `make phpstan` | Static analysis and architecture rules |
| `make cs` | Coding standards |
| `make coverage` | PHPUnit tests with a coverage report |

## Documentation

- [Functional specifications and business rules](docs/specs/README.md)
- [Architecture diagram and design decisions](docs/architecture.md)
- [Testing conventions](docs/rules/testing.md) and [acceptance scenarios](tests/Acceptance)
- [Development guidelines (AGENTS.md)](AGENTS.md)

## Use of AI

AI has become a full-time teammate throughout the development of this little project. It has helped me explore alternatives, implement features and even question some of my own decisions. And, as in any development team, we haven't always agreed.

❤️ *As with most things in life… listen, think, challenge, repeat.*
