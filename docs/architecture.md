# Architecture

[← Back to the README](../README.md#architecture) · [Functional specs](specs/README.md)

I chose hexagonal architecture to keep the business rules independent of the console and storage.

```mermaid
flowchart LR
    ui["UI · Symfony Console"] --> app["Application · Use cases"]
    app --> domain["Domain · Machine and business rules"]
    app --> port["Domain · VendingMachineRepository"]
    storage["Infrastructure · In-memory repository"] -. implements .-> port
```

## Architectural decisions

| Decision | Why | Trade-off |
| --- | --- | --- |
| Hexagonal architecture | Change adapters without rewriting business rules. | More interfaces and wiring. |
| [One aggregate](../src/Domain/VendingMachine.php) | Update stock and payment together or leave both untouched. | Even a small restock requires loading the whole machine. |
| Symfony Console | A CLI covers every current use case. | I wire dependencies by hand in [`bin/console`](../bin/console). |
| [In-memory storage](../src/Infrastructure/Persistence/InMemoryVendingMachineRepository.php) | One session is enough for the MVP. | State is lost when the session ends. |
| Separate commands and queries | Make it clear which actions change state. | More classes and folders. |
| Direct handler calls | Follow each action from the console to its handler. | Adding an action means updating the console constructor. |

## Layers

| Layer | Responsibility |
| --- | --- |
| [Domain](../src/Domain) | Enforce business rules and define the repository interface. |
| [Application](../src/Application) | Coordinate use cases and prepare responses. |
| [Infrastructure](../src/Infrastructure) | Store the machine between actions. |
| [UI](../src/UI) | Parse console input and display results. |

## Architecture tests

Run `make phpstan` to check [layer dependencies](../tests/Architecture/LayersTest.php) and [use case naming and namespaces](../tests/Architecture/UseCasesTest.php) with PHPat and PHPStan.

The in-memory repository returns the same instance, so a missing `save()` can go unnoticed. In unit tests I use [`CopyingVendingMachineRepository`](../tests/Unit/Application/CopyingVendingMachineRepository.php) to catch that mistake.

## How I would evolve the system

I approached this project with an MVP mindset. Here's what I'd revisit as requirements change.

| When… | I would consider… |
| --- | --- |
| State must survive restarts | A database-backed implementation of the repository interface. |
| Two requests can update the same machine at once | Transactions and version checks to prevent lost updates. |
| Other systems need to react to sales or stock changes | Domain events and asynchronous processing. |
| A failed purchase is hard to diagnose | Structured logs, failure metrics and a trace ID for each purchase. |
| One installation manages multiple machines | A unique ID and a separate aggregate for each machine. |
| Other clients need access | A REST API that calls the existing handlers. |
| Clients retry requests after a timeout | Idempotency keys to prevent duplicate operations. |
