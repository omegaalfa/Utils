# How can I contribute?

[English](CONTRIBUTING.md) | [Português (Brasil)](docs/pt-BR/CONTRIBUTING.md)

Use PHP 8.4 as the minimum syntax version; also validate on 8.5 and 8.6. Install
development dependencies with `composer install`; keep extensions required by
PHPUnit and local tools enabled. `pcntl_fork()` allows the concurrency test to
run instead of being skipped. Coverage requires Xdebug in coverage mode or
another driver supported by PHPUnit.

## Which quality gates should I run?

```bash
composer validate --strict
composer audit
composer check-platform-reqs
composer quality
composer test-coverage
```

`composer quality` already runs validate/audit/platform/lint/test/PHPStan/CS
Fixer; isolated commands are for diagnosis and need not be repeated on the same
tree. Gates: line coverage ≥95%; global MSI and Covered MSI ≥90% using exact
counts, without rounding; PHPStan MAX on src/tests; lint and CS Fixer without
errors; PHPUnit on PHP 8.4/8.5/8.6. Do not add exclusions or semantically empty
tests to reach percentages.

During implementation, run targeted tests. Consolidate relevant changes before
one final full `composer quality:full` run (includes Infection). If Infection
was run separately, reuse its valid result for validation instead of triggering
another run indirectly. Documentation or benchmark-only changes reuse the
consolidated baseline. Mutation errors/timeouts require individual triage; a
survivor is not automatically a defect or an equivalent mutant.

## How should I propose API changes?

Preserve signatures, named parameters, types, exceptions, keys/order, and side
effects. Do not add external runtime packages. Fix defects with a reproduction
and a semantically useful regression test; document changes in the module guide,
API reference, and CHANGELOG. Discuss broad proposals, their cost, security, and
compatibility before implementation.

## How should I change documentation and benchmarks?

Every PHP example should load the autoloader, import classes, initialize its
inputs, and make errors/cleanup explicit. Run examples against private fixtures;
do not use real user files. API signatures use `text` blocks and are not
executable examples. Document what was executed and what was only reviewed. For
measurements, follow [benchmarks/README.md](benchmarks/README.md), with Xdebug
unloaded and no concurrent QA load. Do not extrapolate local throughput to
production or compare different contracts as equivalent.
