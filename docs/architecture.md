# Architecture

[← Back to the README](../README.md#architecture) · [Functional specs](specs/README.md)

## Overview

I chose hexagonal architecture to keep the rules for a sale independent of the console and storage.

Take a customer who inserts 1 for a bottle of water that costs 0.65. If the machine can't give back 0.35, the water must still be there and the customer must be able to get their coin back. The same rule applies whether the request comes from the console or a future API.

## Layers

The arrows show which parts of the code depend on each other. The domain defines the repository interface, and the in-memory adapter implements it.

```mermaid
flowchart LR
    ui["UI · Symfony Console"] --> app["Application · Use cases"]
    app --> domain["Domain · Machine and business rules"]
    app --> port["Domain · VendingMachineRepository"]
    storage["Infrastructure · In-memory repository"] -. implements .-> port
```

| Layer | Responsibility | May depend on |
| --- | --- | --- |
| [Domain](../src/Domain) | Enforce business rules and define the repository interface | PHP only |
| [Application](../src/Application) | Coordinate each use case and prepare its response | Domain |
| [Infrastructure](../src/Infrastructure) | Store the machine between actions | Domain and libraries |
| [UI](../src/UI) | Parse console input and display results | Application, Symfony Console and other libraries |

[`bin/console`](../bin/console) wires the adapters and handlers together. The UI and infrastructure layers have no direct dependency on each other.

Commands, queries and responses carry data across the UI boundary. Domain objects stay behind it. Business exceptions extend PHP's `DomainException`, so the console can display their messages without importing specific domain exceptions.

## How a purchase works

1. The console turns `GET-WATER` into a `BuyProductCommand`.
2. [`BuyProductHandler`](../src/Application/Command/BuyProduct/BuyProductHandler.php) loads the machine and calls `sell()`.
3. [`VendingMachine`](../src/Domain/VendingMachine.php) checks availability, payment and change. It calculates the new stock levels before updating the machine.
4. On success, the handler saves the machine and returns the product and change. If the machine rejects the sale, the exception reaches the console and the handler skips `save()`.

For the water example, the console displays `NO EXACT CHANGE`. The [acceptance scenario](../tests/Acceptance/there-is-no-exact-change.txt) then asks for the coin back.

## Decisions

### The machine is a single aggregate

I kept product stock, coin stock and inserted money together because a sale affects all three. Skipping `save()` alone wouldn't protect the customer's money if the machine had already changed in memory. That's why `sell()` only updates the aggregate once every check has passed.

### Symfony Console

I started with the full Symfony framework because I thought I'd need HTTP endpoints. The console was the only interface I actually needed, so I kept `symfony/console` and wired the dependencies by hand. Each new handler needs an entry in `bin/console`, but I can see how the whole application fits together in one file.

### In-memory storage

With an MVP mindset, I chose to keep things simple. The machine only needs to remember its state during a session, so an in-memory repository is enough. If that changes, I can introduce a different persistence implementation without touching the business rules.

The [repository](../src/Infrastructure/Persistence/InMemoryVendingMachineRepository.php) returns the same machine instance on every call. A handler can forget to call `save()` and still appear to work. In unit tests I use a [repository that copies the machine](../tests/Unit/Application/CopyingVendingMachineRepository.php) so the next read only sees changes the handler saved.

### Commands and queries

I chose to call each action's handler directly from the console. A bus would add another step between the console and the code I want to follow. Separate folders add a little nesting, but they make it easy to see which actions can change the machine.

A query handler can read a price or check availability to build a response. The domain decides whether a sale can go ahead.

## Folders

| Path | What belongs here |
| --- | --- |
| `src/Domain/` | The aggregate at the root, with immutable values in `ValueObject/`, ports in `Repository/` and business exceptions in `Exception/` |
| `src/Application/Command/` | One folder per action that changes state, such as `BuyProduct/`. The handler saves the machine on success. |
| `src/Application/Query/` | Read-only actions such as `ShowProducts/`. Query handlers never save the machine. |
| `src/Infrastructure/Persistence/` | Repository implementations |
| `src/UI/Console/` | Symfony commands ending in `ConsoleCommand` to distinguish them from application commands |

Each use case groups its `Command` or `Query` with its `Handler` and any `Response` classes. Unit tests mirror the source folders under `tests/Unit/`.

Run `make phpstan` to check [layer dependencies](../tests/Architecture/LayersTest.php) and [use case naming and namespaces](../tests/Architecture/UseCasesTest.php). CI runs the same checks.
