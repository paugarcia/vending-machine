# Architecture

How the project is built and why: its structure, the dependencies allowed between its parts, and the technical decisions that affect the whole project.
What the machine does is described in the [specs](specs/README.md).

## Overview

The project follows a hexagonal architecture. The business rules sit in the centre and know nothing about the outside: they do not know whether an action comes from a console or an API, or where the state is kept.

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

All the classes of the application live in `src/`, in one of four layers:

| Layer          | Contains                                                             | May depend on                                    |
|----------------|----------------------------------------------------------------------|--------------------------------------------------|
| Domain         | The machine, its rules, and the ports it needs from the outside      | Nothing but PHP                                  |
| Application    | One use case per action: it loads the machine, calls it and saves it | Domain                                           |
| Infrastructure | The adapters the application uses, such as the storage               | Domain, Symfony and other libraries              |
| UI             | The adapters that use the application: console commands today, controllers if an API is added | Application, Symfony and other libraries |

- UI and Infrastructure never depend on each other. The Symfony container connects them.
- UI knows only Application. Commands and results carry plain data, never objects of Domain. Business exceptions extend PHP's `DomainException`, so that UI can show their message without depending on Domain.
- Use cases coordinate and never decide. A business rule in a use case belongs in the domain.
- Architecture tests check these dependencies in CI, so breaking one blocks the merge. They are added before the first business class.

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
    Exception/        broken business rules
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

- The aggregate lives directly in the root of Domain, because a single class does not need a folder. Every other class goes in the folder of its role.
- Application is grouped by action, so that its folders show what the machine can do.
- Create a folder when it has something to hold. Agree a new one with the user and add it here.
- Symfony console commands end in `ConsoleCommand`, so that they are not mistaken for the commands of the use cases.

## Decisions

### D1: Hexagonal architecture

- **Decision:** separate the business from the technology with ports, which are interfaces declared by the inside, and adapters, which implement or call them from the outside.
- **Alternatives:** classic layers, where the business depends on the persistence; a simple structure without layers.
- **Reasons:** the business rules can be tested on their own, without a console or storage. The way in and the storage can change without touching the rules: an API would be one more adapter that calls the same use cases.
- **Consequences:** more files and more indirection from the start. UI is separate from Infrastructure to tell the adapters that call the application from the ones it calls, at the price of one more layer. It would not pay off in a throwaway script.

### D2: The machine is a single aggregate

- **Decision:** products, coins for change and inserted money belong to one aggregate, the machine. Every change of state goes through it, and it checks every rule before it changes anything.
- **Alternatives:** separate aggregates for products, coins and inserted money, coordinated by the use cases.
- **Reasons:** a purchase touches all three at once, and must happen completely or not at all. With separate aggregates, a failure halfway could take a product out of stock without giving the change. Checking first means that a rejected action leaves the machine as it was, without having to undo anything.
- **Consequences:** the aggregate could grow into a class that does everything. To avoid it, the logic is shared out among small value objects inside the domain. It would be reconsidered if several machines shared their stock or many users changed the same machine at once.

### D3: The full Symfony framework, only in UI and Infrastructure

- **Decision:** use the full framework, and keep it out of Domain and Application.
- **Alternatives:** only the Console component, with the start-up code written by hand; no framework.
- **Reasons:** its container connects each port with its adapter through configuration, the console is already integrated, and adding HTTP endpoints later needs a new adapter instead of a new foundation. Symfony is the vehicle, not the business.
- **Consequences:** more dependencies and configuration than a console application strictly needs. Keeping it out of the business code limits the cost of upgrading or replacing it.

### D4: State in memory, behind a port

- **Decision:** in this first version, the state of the machine lives in memory, behind a storage port. The adapter keeps the machine itself, not a copy.
- **Alternatives:** a JSON file; a database.
- **Reasons:** it is the simplest option that supports the whole purchase flow, and the port lets another storage replace it without touching the business rules.
- **Consequences:** the state lasts as long as the process, so the console has to be an interactive session: with one process per action, the inserted coins would be lost between actions. Closing it loses the state. What the machine contains when it starts is business behaviour, so a spec defines it. As the adapter does not keep copies, a change is visible even if the use case forgets to save it, so the tests of each use case have to check that it saves. Keeping the state between sessions is left for a later version.

### D5: One command and one handler per use case, without a bus

- **Decision:** each action is an immutable command with plain data, and a handler that runs it and returns plain data when there is something to show. UI calls the handler directly.
- **Alternatives:** the same handlers behind a command bus; one application service with a method per action.
- **Reasons:** each use case is explicit and tested on its own. A single service tends to grow and mix them.
- **Consequences:** without a bus there is no common place for concerns such as logging or transactions. It would be reconsidered when several use cases need one. Handlers have to translate between plain data and the objects of the domain, in exchange for a UI that does not depend on them.
