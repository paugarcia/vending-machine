# Pull requests

## Content

- Give each pull request one purpose, small enough to review in one sitting.
- Write the title like a commit message, as described in [commits.md](commits.md#messages).
- Describe the change with these sections, and leave out the ones that do not apply:
  - **Why:** the problem or the need.
  - **What:** the main changes, not a list of files.
  - **Decisions:** the options considered and the reason for the one chosen.
  - **How to verify:** the commands to run or the behaviour to check.
- Do not add AI attribution lines, for the same reason as in [commits](commits.md#messages).

## Labels

Give every pull request exactly one label, the one that matches its main purpose:

| Label      | Use it for                                                     |
|------------|----------------------------------------------------------------|
| `feature`  | Adding or extending product or domain capabilities             |
| `bugfix`   | Fixing incorrect behaviour                                     |
| `refactor` | Restructuring code without changing intended behaviour         |
| `quality`  | Code quality, static analysis or maintainability               |
| `docs`     | Documentation, specs or project rules                          |
| `build`    | Build, runtime, dependencies or developer tooling              |
| `infra`    | Infrastructure or persistence                                  |

Do not create new labels. When none clearly fits, or more than one does, ask the user before applying any.

## Review and merge

- Merge only when every check is green. When one fails, fix the cause, not the check.
- Address review comments with new commits, so that the reviewer can see what changed.
- Merge with a merge commit, never squash: the individual commits are part of what is reviewed.
- Delete the branch after merging it.
