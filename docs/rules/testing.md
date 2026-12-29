# Testing

Tests describe what the system does. A reader should learn the behaviour from their names alone.

## Levels

Test each behaviour at the lowest level that can prove it.

| Level        | Proves                                                   | Uses                                  |
|--------------|----------------------------------------------------------|---------------------------------------|
| Unit         | Business rules and their edge cases                      | Objects in memory, no input or output |
| Architecture | That the code respects the agreed structure              | Static analysis, without running code |
| Integration  | That an adapter works with the real technology behind it | The real file system, for example     |
| Acceptance   | That a complete user scenario works                      | The assembled application             |

- Most tests are unit tests. They cover every rule, limit and failure.
- Unit tests never touch the file system, the network, the clock or randomness.
- When a structural rule can be checked automatically, add an architecture test instead of relying on review. Register each new class of architecture tests in `phpstan.neon`, or its rules are ignored.
- Keep integration tests few and focused on one adapter, including how it fails.

## Acceptance scenarios

- Cover the main scenarios only, and leave the edge cases to unit tests.
- Write them in business language that someone outside the team can read: no classes, commands or technical details.
- Run them through the real entry point of the application, never by calling the domain directly.

## Writing tests

- Every change of behaviour comes with a test. Write the test first when practical.
- Every bug fix starts with a test that fails because of the bug.
- Name test methods after the behaviour: `test_it_<does_something>_when_<condition>`.
- Check one behaviour per test, with its setup, action and assertion easy to tell apart.
- Use a data provider when the same rule applies to several values, and name each case.
- Assert on results and visible state, not on how the code reaches them.
- In the unit test of a use case that changes the machine, check that it saves it. [The storage in memory](../architecture.md#state-in-memory-behind-a-port) would hide the mistake.
- In a unit test, check the class of an exception and not its message. What the customer reads is checked in the acceptance scenarios, with the exact text.

## Test doubles

- Use real domain objects. Do not mock value objects or entities.
- Replace only what crosses a boundary, and prefer a simple in-memory implementation to a mock.

## Coverage

Coverage shows what is not tested; it does not prove that the rest is tested well. Do not write tests only to raise the number.
