# Architecture

How the project is built and why: the layers, what each one can use, and the technical decisions behind it.
What the machine does is described in the [specs](specs/README.md).

## Overview

We use a hexagonal architecture. The business rules are in the centre and know nothing about the outside: it makes no difference to them if an action comes from a console or an API, or where the state is stored.

```mermaid
flowchart LR
    user([User]) --> ui
    ui[UI<br/>console, input adapter]
    subgraph core[Independent of any framework]
        application[Application<br/>use cases]
        domain[Domain<br/>business rules and ports]
    end
    infrastructure[Infrastructure<br/>storage, output adapter]
    ui --> application
    application --> domain
    infrastructure -. implements a port .-> domain
```

## Layers

All our classes are in `src/`, split into four layers:

| Layer          | Contains                                                             | May depend on                                    |
|----------------|----------------------------------------------------------------------|--------------------------------------------------|
| Domain         | The machine, its rules, and the ports it needs from the outside      | Nothing but PHP                                  |
| Application    | One use case per action: it loads the machine, calls it and saves it | Domain                                           |
| Infrastructure | The adapters the application uses, such as the storage               | Domain, Symfony and other libraries              |
| UI             | The adapters that call Application: the console today, maybe an API later | Application, Symfony and other libraries         |

- UI and Infrastructure never depend on each other. The Symfony container connects them.
- UI only knows Application. Commands and results carry plain data, never domain objects. Business exceptions extend PHP's `DomainException`, so UI can show their message without knowing Domain.
- The [architecture tests](../tests/Architecture/LayersTest.php) check these dependencies. They run with `make phpstan` and in CI, so we cannot merge if one is broken.

> [!IMPORTANT]
> **Business rules live in Domain, never in Application.** It is easy to end up putting them in a use case without meaning to. A use case only loads the machine, calls it and saves it: if a handler has to check a price, the stock or the coins, that logic belongs in the machine.

## Folders

```
bin/
  console             the entry point, which starts the kernel
config/               Symfony configuration, which connects each port with its adapter
src/
  Domain/
    VendingMachine    the aggregate, directly in the root
    ValueObject/      immutable values, such as a coin
    Repository/       storage ports
    Exception/        business exceptions
  Application/
    InsertCoin/       one folder per action, with its command and its handler
  Infrastructure/
    Persistence/      storage adapters
    Symfony/          the kernel
  UI/
    Console/          Symfony console commands
tests/
  Unit/               same path as the class under test
  Integration/
  Acceptance/
  Architecture/
```

- `VendingMachine` is in the root of Domain because a single class does not need its own folder. Everything else goes in the folder for its role.
- Application has one folder per action, so you can see what the machine does just by looking at them.
- Do not create empty folders. If you need a new one, agree it with the user first and add it here.
- Symfony console commands end in `ConsoleCommand`, so we do not confuse them with the use case commands.

## Decisions

### D1: Hexagonal architecture

We keep the business rules apart from the technology, using ports and adapters. This gives us the flexibility to add an API later, or to keep iterating on the product, without rewriting the rules. The price is more files from the start.

### D2: The machine is a single aggregate

A purchase touches products, coins for change and inserted money at once, and it is all or nothing. That is why they all belong to the machine, which checks every rule before it changes anything.

### D3: The full Symfony framework, only in UI and Infrastructure

Symfony gives us the console and the container, and lets us add HTTP endpoints later. It is more than a console application needs, so we keep it out of Domain and Application.

### D4: State in memory, behind a port

Memory is enough for this first version, and the port lets us move to a file or a database later. The state is lost when the process ends, so the console has to be an interactive session.

The adapter keeps the machine itself, not a copy, so the tests of each use case have to check that it saves.

### D5: One command and one handler per use case, without a bus

Each action has its own command and handler, so it is explicit and easy to test. Both use plain data, so UI does not depend on Domain. We will add a bus if several use cases need something in common, such as logging or transactions.
