# Continuous integration

Every pull request and every push to `main` runs [one job](../.github/workflows/ci.yml), `qa`:

```mermaid
flowchart LR
    trigger[Pull request<br/>or push to main] --> build[make build]
    build --> install[make install]
    install --> qa[make qa]
    qa --> check{{qa check}}
```

These are the same commands we use while developing, in the same Docker setup. If CI fails, `make qa` shows the same error on your machine.

## What it checks

`make qa` stops at the first check that fails:

1. **Style**, with PHP CS Fixer.
2. **Types and architecture**, with PHPStan at its maximum level. If Domain starts to depend on Symfony, for example, [this check](../tests/Architecture/LayersTest.php) fails.
3. **Tests**, with PHPUnit: unit, integration and acceptance, in random order.

Nobody can merge into `main` until `qa` is green. It runs again after the merge, because two pull requests that pass on their own can still break each other.
