# Vending Machine

[![CI](https://github.com/paugarcia/vending-machine/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/paugarcia/vending-machine/actions/workflows/ci.yml)

A command-line vending machine built with PHP 8.5 and Symfony Console.
Customers can browse products, buy a drink or get their coins back. Technicians can inspect and replenish the stock.

[Getting started](#getting-started) · [Usage](#usage) · [Architecture](#architecture) · [Testing](#testing-and-quality) · [Specifications](docs/specs/README.md)

## Getting started

You need [Docker](https://docs.docker.com/get-docker/) with Docker Compose v2 and GNU Make.
PHP and Composer run inside the container.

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

A successful `SERVICE` is silent. The machine sells a bottle of water for 0.65 and gives back 0.35 in two coins.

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

### Examples

Continue from the first purchase. Lines starting with `->` show the machine's output.

**Try to buy another water.** One bottle remains, but the first purchase used the last two coins available for change.
You can still recover your payment.

```text
1, GET-WATER
-> NO EXACT CHANGE
RETURN-COIN
-> 1
```

**Pay the exact price.** The machine can still sell soda without giving change.

```text
1, 0.25, 0.25, GET-SODA
-> SODA
```

**Cancel a payment.** You can also ask for your coins back before selecting a product.

```text
0.10, 0.10, RETURN-COIN
-> 0.10, 0.10
```

Run `STOCK` to check the result. One water and one juice remain. The machine holds two coins of 1 and two of 0.25.

## Business rules

- A rejected purchase leaves the products, coin stock and inserted money unchanged.
- The machine gives exact change using the fewest available coins of 0.05, 0.10 and 0.25.
  Coins inserted for a purchase only enter the stock once the sale succeeds.
- `SERVICE` replaces each specified quantity with a value from 0 to 999. Omitted quantities stay unchanged.
- `SERVICE` and `STOCK` require the customer to spend or reclaim any inserted money first.

The [functional specifications](docs/specs/README.md) cover each action, including error responses, limits and examples.

## Architecture

A sale updates the product stock, coin stock and inserted money together.
The [VendingMachine aggregate](src/Domain/VendingMachine.php) owns all three so it can check the whole sale before changing any of them.

The application uses a hexagonal architecture. Command handlers save changes through a repository, while queries only read the machine.
Symfony Console handles input and output, and an in-memory repository keeps the machine alive for the session.

See the [architecture diagram and design decisions](docs/architecture.md) for dependency rules and trade-offs.

## Testing and quality

`make qa` runs the same style checks, static analysis and tests as CI on every pull request.

| Command | What it checks |
| --- | --- |
| `make test` | Unit, integration and acceptance tests with PHPUnit |
| `make phpstan` | Static analysis and architecture rules |
| `make cs` | Coding standards |
| `make coverage` | PHPUnit tests with a coverage report |

Unit tests cover business rules and use cases. Integration tests exercise adapters.
[Acceptance scenarios](tests/Acceptance) run complete sessions through the console entry point.

Run `make help` for all commands.

## Contributing

Start with the [project guidelines](AGENTS.md) and the [testing conventions](docs/rules/testing.md).

## Use of AI

I used Claude and ChatGPT to explore alternatives, implement changes and review the code.
I made the design decisions and reviewed the implementation.
