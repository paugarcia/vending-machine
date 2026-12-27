# Commits and branches

The history is documentation: someone reading it in order should understand how the project was built and why.

## Branches

- Never commit directly to `main`. Every change reaches it through a pull request.
- Work on a `feature/<name>` branch, with a short kebab-case name that describes the change, such as `feature/return-coins`.
- Start each branch from an up-to-date `main`.

## Scope

- Commit only when the user asks for it or has approved a plan that includes it.
- Give each commit one intent. Split unrelated changes; do not split one change just to spread its files.
- Keep tests in the same commit as the behaviour they verify.
- Order commits so that each one makes sense after the previous one and leaves the project working.
- Run `make qa` before every commit, and do not commit while it fails.
- Review the status and the diff before staging, and stage files by name. Do not use `git add -A`.
- Do not commit generated files, dependencies, secrets or local editor settings.

## Messages

Follow [Conventional Commits 1.0.0](https://www.conventionalcommits.org/en/v1.0.0/):

```
<type>[optional scope]: <description>

[optional body]
```

| Type       | Use it for                                           |
|------------|------------------------------------------------------|
| `feat`     | A new capability                                     |
| `fix`      | A correction of wrong behaviour                      |
| `refactor` | A change of structure that keeps the behaviour       |
| `test`     | Tests that are a change on their own                 |
| `docs`     | Documentation and project rules                      |
| `build`    | Docker, dependencies, CI and developer tooling       |
| `chore`    | Maintenance that fits none of the above              |

- Write the description in the imperative mood, in lowercase and without a final period: `feat(domain): return the inserted coins`.
- Add a scope only when it makes the affected area clearer.
- Use the body to explain why the change was made when the description is not enough. The diff already shows what changed.
- Mark a breaking change with `!` before the colon.
- Do not add AI attribution lines, such as `Co-Authored-By`. The [README](../../README.md#use-of-ai) states how AI is used in the whole project.
