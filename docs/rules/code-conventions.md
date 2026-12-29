# Code conventions

These rules apply to every PHP file. Formatting follows [PER Coding Style](https://www.php-fig.org/per/coding-style/), and `make cs-fix` applies it.

Target the PHP version required by `composer.json`, and prefer its native features to custom code or libraries.

## Types

- Start every file with `declare(strict_types=1);`.
- Declare the type of every parameter, property, constant and return value.
- Do not silence static analysis errors. Fix the cause.
- Add PHPDoc only for what native types cannot express, such as `list<Item>` or array shapes.

## Classes

- Make classes `final` by default, and open them only for a concrete need.
- Prefer immutable objects: use `readonly` classes, or enums when the set of values is closed.
- Make invalid objects impossible to create: validate on construction.
- Prefer named constructors when they say more than `new`.
- Give aggregates a private constructor and create them only through named constructors, so that the code says in which state each one starts.
- Depend on an interface where a real boundary exists, such as storage or input and output, not by default.

## Use cases and folders

- Before writing a use case, decide whether it changes the machine or only looks at it: its [folder, its name and whether it saves](../architecture.md#folders) depend on that.
- Do not create empty folders. Agree a new one with the user first, and add it to [the architecture page](../architecture.md#folders).

## Naming

- Name things after the concept they represent in the domain, and use the same word everywhere.
- Use full words. Avoid abbreviations that hide the meaning.
- Write enum cases in PascalCase and class constants in SCREAMING_SNAKE_CASE.

## Methods

- Give each method one job. When distinct steps pile up, extract them into methods with meaningful names.
- Return early instead of nesting conditions.
- Do not write comments that explain what the code does: rename, extract or introduce a type until they are not needed. The reason behind a decision belongs in the commit body or the documentation.

## Exceptions

- Give each broken rule its own exception, named after the problem and ending in `Exception`.
- Let the exception own its message, instead of receiving the text from the caller:
  - Keep a fixed message in `private const string MESSAGE`.
  - Keep a message that needs values in `private const string MESSAGE_TEMPLATE`, and build it with `sprintf` from typed parameters.
- Never swallow an exception. Catch it only where it can be handled or translated.
