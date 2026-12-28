# Continuous integration

What a green check guarantees, and why the pipeline is built this way.

## Overview

[`.github/workflows/ci.yml`](../.github/workflows/ci.yml) defines one job, `qa`. It runs on every pull request and on every push to `main`:

```mermaid
flowchart LR
    trigger[Pull request<br/>or push to main] --> checkout[Checkout]
    checkout --> build[make build]
    build --> install[make install]
    install --> qa[make qa]
    qa --> check{{qa check}}
    check -. required in a pull request .-> merge([Merge allowed])
```

## What it checks

`make qa` runs three checks in this order and stops at the first one that fails:

| Check          | Tool         | Fails when                                                                     |
|----------------|--------------|--------------------------------------------------------------------------------|
| `make cs`      | PHP CS Fixer | The code does not follow the agreed style                                      |
| `make phpstan` | PHPStan      | There is a type error at the maximum level, or a class breaks the architecture |
| `make test`    | PHPUnit      | A unit, integration or acceptance test fails                                   |

- **The architecture is checked too.** The [architecture tests](../tests/Architecture/LayersTest.php) run inside PHPStan. If Domain starts to depend on Symfony, for example, the check fails.
- **The tests are as strict as the analysis.** PHPStan analyses them like the rest of the code. PHPUnit runs them in random order, to expose hidden dependencies between them, and also fails on warnings, notices and deprecations.
- **The checks that do not run the code go first**, so a style or type error is reported without waiting for the tests.

## The same checks everywhere

The workflow contains no check of its own: it calls the same `make` targets that we use while developing, in a container built from the same `Dockerfile`. A local pass and a CI pass mean the same, and a CI failure can be reproduced with `make qa`.

## When it runs

- **On pull requests**, to validate a change before it reaches `main`.
- **On pushes to `main`**, to validate the merged result. A branch does not have to be up to date with `main` to be merged, so two green pull requests can still break each other once combined. This run detects it, although only after the merge.

## Protection of `main`

A check only helps if it cannot be ignored. A GitHub ruleset protects `main`, with no exceptions for anyone:

- Every change arrives through a pull request.
- The `qa` check must be green before merging.
- The branch cannot be deleted or force-pushed.

## Left out on purpose

- **Caching the Docker image or `vendor/`.** A run takes about a minute or less, so a cache would add complexity to save very little.
- **A minimum coverage.** Coverage [shows what is not tested](rules/testing.md#coverage), but a required number invites tests written only to reach it. `make coverage` gives the report when we need it.
