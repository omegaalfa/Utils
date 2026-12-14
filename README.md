<div align="center">

<img src=".github/assets/utils-banner.svg" alt="Omegaalfa Utils — modular PHP utilities" width="100%">

# Omegaalfa Utils

**Small, typed PHP utilities with no external runtime packages.**

[![PHP](https://img.shields.io/badge/PHP-%E2%89%A58.4-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Tests](https://github.com/omegaalfa/Utils/actions/workflows/ci.yaml/badge.svg)](https://github.com/omegaalfa/Utils/actions/workflows/ci.yaml)
[![License](https://img.shields.io/badge/license-MIT-22C55E.svg)](LICENSE)
[![Runtime dependencies](https://img.shields.io/badge/runtime_dependencies-0-0EA5E9.svg)](composer.json)

A modular toolkit for scripts, CLI applications, and microservices.

[English](README.md) | [Português (Brasil)](docs/pt-BR/README.md)

</div>

## What is it for?

Omegaalfa Utils provides 21 independent components for recurring PHP infrastructure tasks, from reading arrays and JSON to running processes, rate limiting, and secure hashing. The project favors small APIs, explicit behavior, and low adoption cost.

Each module has its own responsibility and documentation. Use only the APIs you need; the package imposes no framework, container, or global lifecycle.

## How do I install it?

All modules are currently distributed in the same Composer package:

```bash
composer require omegaalfa/utils
```

Requirements:

| Requirement | Version |
|---|---|
| PHP | 8.4 or later |
| Additional required extensions | mbstring |
| External runtime packages | None; PHP extensions are still required |
| Autoloading | PSR-4; global helpers are opt-in |

Compatibility was validated on PHP **8.4, 8.5, and 8.6** on 64-bit Linux.
Composer declares `php >=8.4` with no upper bound; later versions have not been
validated. `ext-intl` is not required: transliteration uses a limited Latin
mapping. In addition to mbstring, modules use native features such as JSON,
hash, SPL, sessions, and filters. Process and ScriptRunner require enabled
`proc_open` and writable temporary storage; Session requires sessions and a
configured save handler. `pcntl` is used only by concurrency tests, not at
runtime. See [module limitations](docs/OPERATIONS.md).

## How do I run the first example?

Save this as `example.php` in the directory containing `vendor/`, then run
`php example.php` from that directory:

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Arr\Arr;
use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

try {
    $data = ['user' => ['name' => 'Ada']];
    echo Json::encode(['name' => Arr::get($data, 'user.name')]), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

The [complete API reference](docs/API_REFERENCE.md) lists signatures, defaults,
parameter names, public properties, and PHPDocs. Each module guide includes a
complete example and its error contracts.

## Which module should I choose?

| Module | Responsibility | Use it when | Documentation |
|---|---|---|---|
| EnvLoader | Read configuration from trusted `.env` files | Scripts, CLIs, or local development need to load variables | [EN](src/EnvLoader/README.md) · [PT-BR](src/EnvLoader/README.pt-BR.md) |
| Stream | Wrap native resources for incremental I/O | You need to handle files, memory, lines, or CSV without loading everything | [EN](src/Stream/README.md) · [PT-BR](src/Stream/README.pt-BR.md) |
| Session | Manage native sessions while preserving types | A small HTTP application needs a predictable API over `$_SESSION` | [EN](src/Session/README.md) · [PT-BR](src/Session/README.pt-BR.md) |
| Helpers | Optional text, JSON, and validation functions | A script explicitly opts into global functions | [EN](src/Helpers/README.md) · [PT-BR](src/Helpers/README.pt-BR.md) |
| Debug | Typed dumps with optional global shortcuts | You need to inspect values during development | [EN](src/Debug/README.md) · [PT-BR](src/Debug/README.pt-BR.md) |
| Clock | Injectable, deterministic current time | Time-based rules need testing without the wall clock | [EN](src/Clock/README.md) · [PT-BR](src/Clock/README.pt-BR.md) |
| LazyObject | Typed facade over native lazy objects | Expensive construction or hydration should happen on first use | [EN](src/LazyObject/README.md) · [PT-BR](src/LazyObject/README.pt-BR.md) |
| ScriptRunner | Discover and run PHP scripts from a menu | Local routines need navigation, validation, and captured results | [EN](src/ScriptRunner/README.md) · [PT-BR](src/ScriptRunner/README.pt-BR.md) |
| Str | Static string operations | You need contains, slug, truncation, random strings, or masking | [EN](src/Str/README.md) · [PT-BR](src/Str/README.pt-BR.md) |
| Lock | Mutual exclusion between local processes | An operation must not run simultaneously | [EN](src/Lock/README.md) · [PT-BR](src/Lock/README.pt-BR.md) |
| Profiler | Measure time, memory, calls, and steps | You need data to locate bottlenecks | [EN](src/Profiler/README.md) · [PT-BR](src/Profiler/README.pt-BR.md) |
| Filesystem | Files and directories under a root | You need predictable path, write, copy, move, or stream operations | [EN](src/Filesystem/README.md) · [PT-BR](src/Filesystem/README.pt-BR.md) |
| UUID and ULID | Unique identifiers with time ordering | You need IDs without relying on a database | [EN](src/Identifier/README.md) · [PT-BR](src/Identifier/README.pt-BR.md) |
| Retry | Controlled retries for transient failures | APIs, databases, or queues may fail temporarily | [EN](src/Retry/README.md) · [PT-BR](src/Retry/README.pt-BR.md) |
| CLI | Commands, arguments, options, and terminal output | You need to structure a small command-line tool | [EN](src/Cli/README.md) · [PT-BR](src/Cli/README.pt-BR.md) |
| DTO | Readonly, constructor-driven data-transfer objects | Untyped arrays need a predictable contract across layers | [EN](src/Dto/README.md) · [PT-BR](src/Dto/README.pt-BR.md) |
| Arr | Read and transform arrays with dot notation | Nested structures need to be read or rewritten without mutation | [EN](src/Arr/README.md) · [PT-BR](src/Arr/README.pt-BR.md) |
| Process | Run commands without a shell, with timeout and output capture | An external binary needs safe arguments and predictable results | [EN](src/Process/README.md) · [PT-BR](src/Process/README.pt-BR.md) |
| Hasher | Password hashes, HMAC, and native timing-safe comparison | You need native password or signature APIs | [EN](src/Hasher/README.md) · [PT-BR](src/Hasher/README.pt-BR.md) |
| RateLimiter | Per-key attempt limits with a sliding window | Logins, local APIs, or quotas must limit abuse between processes | [EN](src/RateLimiter/README.md) · [PT-BR](src/RateLimiter/README.pt-BR.md) |
| Json | JSON encoding and decoding with explicit failures | Payloads and configuration must not silently treat `false` or `null` as success | [EN](src/Json/README.md) · [PT-BR](src/Json/README.pt-BR.md) |

## How do I choose quickly?

```mermaid
flowchart TD
    A[What problem do I need to solve?]
    A -->|.env configuration| B[EnvLoader]
    A -->|Incremental I/O| C[Stream]
    A -->|Per-user HTTP state| D[Session]
    A -->|Small transformations| F[Helpers]
    A -->|Text operations| G[Str]
    A -->|Prevent simultaneous execution| H[Lock]
    A -->|Find bottlenecks| I[Profiler]
    A -->|Operate on files safely| J[Filesystem]
    A -->|Generate identifiers| K[UUID and ULID]
    A -->|Retry temporary failures| L[Retry]
    A -->|Create commands| M[CLI]
    A -->|Transfer typed data| N[DTO]
    A -->|Inspect values| O[Debug]
    A -->|Control time in tests| P[Clock]
    A -->|Defer object construction| Q[LazyObject]
    A -->|Run scripts from a menu| R[ScriptRunner]
    A -->|Read or rewrite nested arrays| S[Arr]
    A -->|Run an external command without a shell| T[Process]
    A -->|Hash a password or create an HMAC| U[Hasher]
    A -->|Limit attempts per key| V[RateLimiter]
    A -->|Encode or decode JSON| X[Json]
```

> [!IMPORTANT]
> Modules remain in the same Composer package. Install `omegaalfa/utils` and import only the APIs you need.

Modules share platform requirements while they remain in the same package. Global helpers are not registered automatically.

## What are the project principles?

- zero external production packages;
- strict types and modern PHP;
- PSR-4 namespaces under `Omegaalfa\Utils`;
- explicit failures through exceptions;
- contract-based security: commands without a shell, timing-safe comparisons, and file locks;
- incremental processing where applicable;
- no required framework integration;
- automated tests and PHPStan at maximum level.

## How do I develop and validate changes?

```bash
composer install
composer check
composer test-coverage
composer audit
```

`composer check` runs the non-mutation gates, including lint, tests, PHPStan MAX,
and CS Fixer. `composer test-coverage` generates and checks coverage of at least
95%; a coverage driver is required. `composer quality:full` includes Infection:
reserve it for the final validation of relevant changes, and do not rerun it for
documentation or benchmarks alone. See [CONTRIBUTING.md](CONTRIBUTING.md).

## Which quality and performance results have been measured?

The consolidated local baseline is **397 tests and 1,270 assertions** on PHP
8.4/8.5/8.6; coverage **1659/1745 = 95.0716%**; MSI and Covered MSI
**2273/2515 = 90.3777%**, with zero mutation errors or timeouts. These are dated
local results, not a promise for every environment or remote CI run.

In controlled Phase 4 benchmarks, `Stream::copyTo()` with the default buffer to
`/dev/null` used at most **34 KiB of incremental PHP peak allocation** for inputs
from 1 KiB to 16 MiB. This is not RSS or a limit for large CSV rows or consumers
that retain data. RateLimiter performed better across distinct keys: four
workers reached about 51–53 thousand attempts/s, versus 3.7–3.8 thousand/s on
one key with a growing history. Those scenarios combine volume and contention;
measurements on warm tmpfs are not an SLA. See [benchmark data and methodology](benchmarks/README.md).

The quality figures above are a historical baseline predating the later contract
and lazy-traversal work; they do not certify the current worktree. Module READMEs
now include complete EN/PT-BR API contracts and executable examples. The separate
[lazy benchmark summary](benchmarks/results/SUMMARY.md#lazy-filesystem-traversal)
explicitly records its incomplete matrix and sample coverage.

## What security and operational limits should I know about?

Process avoids shell interpretation but still runs with the user's permissions.
Filesystem validates paths but is not a sandbox against concurrent hostile
writers. Locks and RateLimiter are cooperative and depend on the filesystem
mount; they do not coordinate across hosts. Applications must set cookie,
CSRF, and authorization policies for sessions; DTO exports initialized
non-public properties too. Do not expose Debug in production. See
[operations and security limits](docs/OPERATIONS.md).

## How can I contribute?

Before proposing a module, confirm that it:

1. solves a small, well-defined responsibility;
2. does not duplicate a simple native solution without a clear benefit;
3. adds no runtime dependency without justification;
4. has typed contracts, tests, and independent documentation;
5. does not mix responsibilities from another module.

Open an issue to discuss broad changes. Pull requests should pass `composer check` and `composer audit`.

See the [contribution guide](CONTRIBUTING.md) and the [unreleased changelog](CHANGELOG.md).

## License

Distributed under the [MIT license](LICENSE).
