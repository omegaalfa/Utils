# Identifier — Timestamped UUID and ULID identifiers

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Identifier: Timestamped UUID and ULID identifiers" width="100%">

Generate UUIDv7 and canonical ULID strings carrying a millisecond timestamp and random components, without a database service.

## What does this module provide?

- Timestamp extraction without a database.
- Canonical UUIDv7 and uppercase ULID formats.

Generate event/order IDs before database insertion and extract millisecond creation times for routing or diagnostics.

## What are the requirements?

PHP 8.4/8.5/8.6. The package requires mbstring even when this module does not call it directly. No external runtime packages. Install `omegaalfa/utils` as described in the [main README](../../README.md).

64-bit PHP for the full 48-bit timestamp range; native random_bytes and regular expressions.

Save each example separately as `example.php` at the application root (containing `vendor/`) and run `php example.php` there. Examples use synthetic data and do not target real production directories. They also work in this checkout after `composer install`.

## Quick Start: how do I use Identifier?

Generate and inspect an identifier

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Identifier\Uuid;
use Omegaalfa\Utils\Identifier\Ulid;

require getcwd() . '/vendor/autoload.php';

try {
    $milliseconds = 1_800_000_000_000;
    $uuid = Uuid::v7($milliseconds);
    $ulid = Ulid::generate($milliseconds);
    if (Uuid::timestamp($uuid) !== $milliseconds || Ulid::timestamp($ulid) !== $milliseconds) {
        throw new LogicException('Timestamp did not round-trip.');
    }
    echo $uuid, PHP_EOL, $ulid, PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## How can I derive event timestamps from an injected clock?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Clock\FrozenClock;
use Omegaalfa\Utils\Identifier\Uuid;

require getcwd() . '/vendor/autoload.php';

try {
    $clock = new FrozenClock(new DateTimeImmutable('2026-01-01T12:00:00+00:00'));
    $milliseconds = $clock->now()->getTimestamp() * 1000;
    $id = Uuid::v7($milliseconds);
    if (!Uuid::isValid($id) || Uuid::timestamp($id) !== $milliseconds) {
        throw new LogicException('Invalid event identifier.');
    }
    echo $id, PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Which contracts and edge cases matter?

- Timestamps are milliseconds in 0..281474976710655. Null uses the current wall clock. timestamp extracts milliseconds, not seconds.
- UUID validation accepts versions 1–8 with the standard variant, case-insensitively; extraction requires version 7. ULIDs must be uppercase Crockford base32, 26 characters, first character 0–7.
- Different timestamps sort chronologically for the canonical output. Same-millisecond values are random, not monotonic; clock rollback can break chronological ordering.

## Which practices should I follow or avoid?

- Enforce uniqueness in storage; randomness is not an absolute collision guarantee.
- Identifiers expose approximate creation time and are not authorization tokens.

The exceptions below describe library behavior and the shown calls, not a closed list. TypeError, ValueError, OS/extension failures and user-code exceptions may propagate. Do not suppress I/O or invalid-data failures as success.

## What do the recorded benchmarks establish?

Historical PHP 8.4 UUIDv7 fixed-load control: median 1255 ns, p95 1690 ns at the 1 KiB label. The label does not represent an input buffer or byte scalability.

Historical Phase 4 references: three rounds, five warmups and 30 samples per case; Bookworm Docker, CPUs 0–3, four-CPU quota, 512 MiB, Xdebug/JIT disabled. Medians and p95 aggregated across rounds are not a global percentile. These are not SLAs or new measurements of this checkout. The separate lazy study uses five/ten samples and is incomplete; do not combine its samples with the earlier matrix.

Memory denotes incremental PHP allocation, not RSS. Caches, extensions, wrappers and host services limit generalization. See [methodology](../../benchmarks/README.md) and [results with limitations](../../benchmarks/results/SUMMARY.md).

## What is the complete public API?

Signatures below come from the current code and preserve parameter names. `—` means no declared return (for example, a constructor), or no explicit exception in the failure column; native failures are still possible. PHPDoc refines arrays, callables and resources; it does not provide runtime schema validation. T denotes the target class and TResult the inferred operation result.

<a id="ulid"></a>
### `Omegaalfa\Utils\Identifier\Ulid`

[Source](Ulid.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="ulid-generate"></a>`static generate(?int $timestampMilliseconds = null): string` | `string` | Generate a 26-character uppercase ULID; optional timestamp is an unsigned 48-bit millisecond value. | InvalidArgumentException; Random\RandomException |
| <a id="ulid-isvalid"></a>`static isValid(string $ulid): bool` | `bool` | Check canonical uppercase alphabet, length and overflow bits; no lowercase normalization. | — |
| <a id="ulid-timestamp"></a>`static timestamp(string $ulid): int` | `int` | Extract millisecond timestamp from a valid canonical ULID. | InvalidArgumentException |

<a id="uuid"></a>
### `Omegaalfa\Utils\Identifier\Uuid`

[Source](Uuid.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="uuid-v7"></a>`static v7(?int $timestampMilliseconds = null): string` | `string` | Generate canonical UUIDv7; optional timestamp is unsigned 48-bit milliseconds. | InvalidArgumentException; Random\RandomException |
| <a id="uuid-isvalid"></a>`static isValid(string $uuid): bool` | `bool` | Accept standard-variant UUID versions 1–8, case-insensitively; not restricted to v7. | — |
| <a id="uuid-timestamp"></a>`static timestamp(string $uuid): int` | `int` | Extract millisecond timestamp; the input must be a valid version-7 UUID. | InvalidArgumentException |

## How can I compose and verify these contracts?

Related modules: [Clock](../Clock/README.md), [Dto](../Dto/README.md).

Contracts exercised by existing tests: [IdentifierTest.php](../../tests/Identifier/IdentifierTest.php).

[API index](../../docs/API_REFERENCE.md) · [Operational limitations](../../docs/OPERATIONS.md).
