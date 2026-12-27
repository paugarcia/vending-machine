# AGENTS.md

Guidance for everyone who works in this repository, humans and AI agents alike.
This file holds the rules that always apply and points to the detailed ones.
"The user" is the maintainer of the project, who takes the decisions and approves the changes.

## Always

- **Write everything in English:** code, tests, documentation, commit messages, branch names and pull requests. The conversation with the user may be in any language; what reaches the repository may not.
- **Do not invent business decisions.** When a requirement is silent or ambiguous, ask the user and record the answer, with its reason, in the documentation.
- **Write the spec first.** Do not implement business behaviour without an accepted spec.
- **Do not add code without a need.** Build what the current change requires, not what a future one might.

## Commands

Run everything through `make`, which uses the Docker container. Never run `php` or `composer` on the host.

| Command         | What it does                           |
|-----------------|----------------------------------------|
| `make build`    | Builds the Docker image                |
| `make install`  | Installs the dependencies              |
| `make shell`    | Opens a shell in the container         |
| `make run`      | Starts a session with the machine      |
| `make cs`       | Checks the code style                  |
| `make cs-fix`   | Fixes the code style                   |
| `make phpstan`  | Runs the static analysis               |
| `make test`     | Runs the tests                         |
| `make coverage` | Runs the tests with a coverage report  |
| `make qa`       | Runs `cs`, `phpstan` and `test`        |

## Ask the user first

Get explicit approval before you:

- push, or open or merge a pull request;
- amend, rebase or otherwise rewrite existing commits, or bypass a hook;
- add, remove or upgrade a dependency;
- weaken or disable a check, a test or a rule.

## Read before you act

Agents do not load these files on their own. Read the matching one before you start.

| Before you...                        | Read                                                             |
|--------------------------------------|------------------------------------------------------------------|
| Create a branch or a commit          | [docs/rules/commits.md](docs/rules/commits.md)                   |
| Open, update or merge a pull request | [docs/rules/pull-requests.md](docs/rules/pull-requests.md)       |
| Write, implement or change a spec    | [docs/rules/specs.md](docs/rules/specs.md)                       |
| Write or change PHP code             | [docs/rules/code-conventions.md](docs/rules/code-conventions.md) |
| Add a class or a dependency          | [docs/architecture.md](docs/architecture.md)                     |
| Write or change tests                | [docs/rules/testing.md](docs/rules/testing.md)                   |

## Definition of done

A change is done when:

1. it does what was asked, and nothing unrelated;
2. new or changed behaviour is covered by tests;
3. `make qa` passes;
4. the documentation it affects is updated in the same pull request;
5. the user has reviewed it.

Report what was verified and what was not. Never present a skipped or failing check as passed.

## Changing the rules

- Each rule lives in one file only. Link to it instead of repeating it.
- When a decision changes a rule, update the rule in the same pull request and explain the reason in the commit body.
- Add a rule file when there are rules to put in it, and list it in the table above.
