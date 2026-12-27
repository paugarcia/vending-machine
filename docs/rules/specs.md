# Specs

The project follows spec-driven development: what the machine must do is agreed in a spec before it is coded.
Specs live in [docs/specs/](../specs/README.md) and are kept up to date: an `Implemented` spec describes the current system, and an `Accepted` one what will be built next. Git keeps the past.

## When a spec is needed

- New or changed business behaviour needs a spec.
- Refactors, tooling and fixes that restore the behaviour already specified do not.

A feature is a change; a spec is what remains after it. A new feature does not always mean a new spec:

| The change brings...                             | What to do                                                             |
|--------------------------------------------------|------------------------------------------------------------------------|
| A capability the machine did not have            | Write a new spec                                                       |
| A change to a capability it already has          | Edit its spec                                                          |
| A new capability that also changes another one   | Write a new spec that [amends](#changing-an-existing-spec) the other   |

## Content

A spec is a map of business decisions: what the machine does and why. How it is built belongs in the code, and the technical decisions that affect the whole project in [docs/architecture.md](../architecture.md).
If the code were rewritten with other classes and folders, every sentence of the spec should still be true.

- Copy [0000-template.md](../specs/0000-template.md) to `NNNN-kebab-case-title.md`, using the next free number, and add it to the [index](../specs/README.md#index).
- Cover one business capability per spec, short enough to review in one sitting.
- Leave out namespaces, folders, class suffixes and patterns.
- Use the terms of the [glossary](../specs/README.md#glossary). Agree a new term with the user and add it there before using it.
- State each rule in one spec only. Other specs link to it.
- Cover every rule with at least one example.
- In "Verified by", name the test class or scenario file that proves the example, not the method or scenario, so that renaming a test does not change the spec.
- Never renumber or reuse the number of a rule, example or decision. Leave a removed one in place, marked as removed.

## Status

The status is written only in the spec itself, and is always one of these:

| Status        | Meaning                                                      |
|---------------|--------------------------------------------------------------|
| `Draft`       | It is being written or still has open questions              |
| `Accepted`    | The user has approved it and it is ready to be implemented   |
| `Implemented` | The code does what it says, and "Verified by" is filled in   |
| `Superseded`  | Another spec replaces it completely                          |
| `Discarded`   | It was decided not to do it, and the spec explains why       |

Never delete a spec that has reached `main`.

## Workflow

Defining a spec and developing it are separate pull requests. The first one discusses what the machine must do, and the second one how it is built, so a business decision is agreed before any code depends on it and is never lost in a code review.

1. **Spec pull request:** contains only the spec, its index entry and its glossary terms. Resolve every open question and mark it `Accepted` before merging.
2. **Development pull request:** contains the code and the tests of an `Accepted` spec. Fill in "Verified by" and mark it `Implemented`.

There is one exception: when a rule or a decision of an `Implemented` spec changes on its own, without a new spec, agree it with the user first, and then change the spec, the code and the tests in a single pull request. Otherwise the spec and the code would contradict each other in `main`.
If the spec is only `Accepted`, there is no code to change yet, so the change goes in a spec pull request.

A refactor that comes up while writing a spec goes in its own pull request.

## Changing an existing spec

Changing an earlier spec is normal. Doing it without saying so is not.

| Case                                       | What to do                                                                       |
|--------------------------------------------|----------------------------------------------------------------------------------|
| A typo or a clarification                  | Edit the spec and explain it in the commit                                       |
| A new spec changes a rule or a decision    | Declare it in the new spec, under "Amends", with the reason                      |
| A rule or a decision changes on its own    | Follow the exception in [Workflow](#workflow) and explain the reason in the commit body |
| Another spec replaces it completely        | Mark it `Superseded` and link the new one                                        |

- When a new spec amends or replaces an `Implemented` one, it only announces the change. Edit the earlier spec in the development pull request, together with the code and the tests, so that an `Implemented` spec never describes behaviour that does not exist.
- When the need for a change appears in the middle of a development, stop and agree it with the user before going on. Never adjust a spec afterwards to match the code.
