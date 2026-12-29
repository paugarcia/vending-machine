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
| Application    | One use case per action: it loads the machine, calls it and saves it if it changes | Domain                                           |
| Infrastructure | The adapters the application uses, such as the storage               | Domain and libraries                             |
| UI             | The adapters that call Application: the console today, maybe an API later | Application, Symfony Console and other libraries |

- UI and Infrastructure never depend on each other. `bin/console` connects them.
- UI only knows Application. Commands, queries and results carry plain data, never domain objects. Structured data goes in a response class, not in an associative array. Business exceptions extend PHP's `DomainException`, so UI can show their message without knowing Domain.
- The architecture tests check [these dependencies](../tests/Architecture/LayersTest.php), and that [each use case](../tests/Architecture/UseCasesTest.php) is in the right folder for its name. A new test class has to be added to `phpstan.neon`, or its rules are ignored. They run with `make phpstan` and in CI, so we cannot merge if one is broken.

> [!IMPORTANT]
> **Business rules live in Domain, never in Application.** It is easy to end up putting them in a use case without meaning to. A use case only loads the machine, calls it and saves it: if a handler has to check a price, the stock or the coins, that logic belongs in the machine.

## Folders

```
bin/
  console             the entry point, which creates the objects and connects each port with its adapter
src/
  Domain/
    VendingMachine    the aggregate, directly in the root
    ValueObject/      immutable values, such as a coin
    Repository/       storage ports
    Exception/        business exceptions
  Application/
    Command/          use cases that change the machine
      InsertCoin/     one folder per action, with its command, its handler and its response if it returns structured data
    Query/            use cases that only look at the machine
      ShowProducts/   the same, with a query instead of a command
  Infrastructure/
    Persistence/      storage adapters
  UI/
    Console/          Symfony console commands
tests/
  Unit/               same path as the class under test
  Integration/
  Acceptance/
  Architecture/
```

- `VendingMachine` is in the root of Domain because a single class does not need its own folder. Everything else goes in the folder for its role.
- Application has one folder per action, inside `Command` or `Query`, so you can see what the machine does, and which actions change it, just by looking at them.
- Do not create empty folders. If you need a new one, agree it with the user first and add it here.
- Before writing a use case, decide whether it changes the machine or only looks at it. If it changes it, it goes in `Command/`, its input ends in `Command`, and the handler saves the machine. If it only looks at it, it goes in `Query/`, its input ends in `Query`, and the handler never saves it.
- Symfony console commands end in `ConsoleCommand`, so we do not confuse them with the use case commands.

## Decisions

### Hexagonal architecture

We can add an API or change the storage without touching the business rules, at the price of more files.

### The machine is a single aggregate

A purchase changes products, coins and inserted money at once, and it is all or nothing.

### Only the Symfony console, not the full framework

We started with the full framework, thinking of HTTP endpoints that nobody has asked for. It was a mistake: the console is the only way to use the machine, and `symfony/console` is enough for it.

`bin/console` creates the objects by hand, at the price of adding each new handler there.

### State in memory, behind a port

It is enough for a first version, but the state is lost when the process ends, so the console is an interactive session.

The adapter keeps the machine itself, not a copy, so the tests of each use case that changes the machine have to check that it saves.

### One command or query and one handler per use case, without a bus

It is explicit and easy to test. We will add a bus if several use cases need something in common, such as logging.

### Commands and queries in separate folders

You can see which actions change the machine without opening them, at the price of one more level of folders.
