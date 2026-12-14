# Profiler — Monotonic timing and retained-memory observations

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Profiler: Monotonic timing and retained-memory observations" width="100%">

Measure named synchronous operations with hrtime and aggregate calls, duration extrema and PHP memory deltas.

## What does this module provide?

- Named monotonic measurements.
- Aggregate snapshots and retained-memory deltas.

Compare stages inside a job to locate expensive operations, then design isolated benchmarks for performance decisions.

## What are the requirements?

PHP 8.4/8.5/8.6. The package requires mbstring even when this module does not call it directly. No external runtime packages. Install `omegaalfa/utils` as described in the [main README](../../README.md).

Native hrtime and memory_get_usage; no sampling agent or benchmark framework.

Save each example separately as `example.php` at the application root (containing `vendor/`) and run `php example.php` there. Examples use synthetic data and do not target real production directories. They also work in this checkout after `composer install`.

## Quick Start: how do I use Profiler?

Measure and inspect a snapshot

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Profiler\Profiler;
use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

try {
    $profiler = new Profiler();
    $json = $profiler->measure('encode-order', static fn (): string => Json::encode(['id' => 'ORD-42']));
    $entry = $profiler->get('encode-order');
    if ($entry === null || $entry->calls !== 1) { throw new LogicException('Missing measurement.'); }
    echo $json, PHP_EOL, $entry->totalDurationMilliseconds(), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## How can I aggregate repeated stages and retain failure diagnostics?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Profiler\Profiler;

require getcwd() . '/vendor/autoload.php';

try {
    $profiler = new Profiler();
    foreach ([1, 2, 3] as $batch) {
        $profiler->measure('batch', static fn (): array => range(1, $batch * 10));
    }
    try {
        $profiler->measure('rejected', static fn (): never => throw new RuntimeException('Synthetic rejection.'));
    } catch (RuntimeException $expected) {
        if ($profiler->isActive('rejected')) { throw new LogicException('Stage remained active.'); }
    }
    foreach ($profiler->slowest(2) as $entry) {
        echo $entry->name, ': ', $entry->calls, ' calls', PHP_EOL;
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Which contracts and edge cases matter?

- An active name cannot be started twice; stop requires an active name. Different names can overlap. measure returns the operation result and records in finally, including failures.
- Memory deltas observe retained PHP allocation, can be negative and are not peak memory, RSS or total allocations. Timing includes measurement overhead.
- Statistics are local to this instance and kept until reset. ProfileEntry and Measurement expose readonly fields; direct constructors do not validate values, so calls=0 makes average methods divide by zero.

## Which practices should I follow or avoid?

- Use repeated isolated benchmark samples for performance claims; one Profiler reading is diagnostic evidence only.
- Do not reuse the same active name recursively or reset a shared instance while another operation is measured.

The exceptions below describe library behavior and the shown calls, not a closed list. TypeError, ValueError, OS/extension failures and user-code exceptions may propagate. Do not suppress I/O or invalid-data failures as success.

## What is the complete public API?

Signatures below come from the current code and preserve parameter names. `—` means no declared return (for example, a constructor), or no explicit exception in the failure column; native failures are still possible. PHPDoc refines arrays, callables and resources; it does not provide runtime schema validation. T denotes the target class and TResult the inferred operation result.

<a id="measurement"></a>
### `Omegaalfa\Utils\Profiler\Measurement`

[Source](Measurement.php).

Public fields (direct constructors enforce native types, not domain rules):

| Field | Type | Readonly |
|---|---|---|
| `$name` | `string` | yes |
| `$durationNanoseconds` | `int` | yes |
| `$memoryDeltaBytes` | `int` | yes |

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="measurement-__construct"></a>`__construct(string $name, int $durationNanoseconds, int $memoryDeltaBytes)` | `—` | Store readonly name, nanosecond duration and retained-memory byte delta without validation. | — |
| <a id="measurement-durationmilliseconds"></a>`durationMilliseconds(): float` | `float` | Convert durationNanoseconds by dividing by one million. | — |

<a id="profileentry"></a>
### `Omegaalfa\Utils\Profiler\ProfileEntry`

[Source](ProfileEntry.php).

Public fields (direct constructors enforce native types, not domain rules):

| Field | Type | Readonly |
|---|---|---|
| `$name` | `string` | yes |
| `$calls` | `int` | yes |
| `$totalDurationNanoseconds` | `int` | yes |
| `$minimumDurationNanoseconds` | `int` | yes |
| `$maximumDurationNanoseconds` | `int` | yes |
| `$totalMemoryDeltaBytes` | `int` | yes |

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="profileentry-__construct"></a>`__construct(string $name, int $calls, int $totalDurationNanoseconds, int $minimumDurationNanoseconds, int $maximumDurationNanoseconds, int $totalMemoryDeltaBytes)` | `—` | Store readonly aggregate fields; direct construction does not validate calls or durations. | — |
| <a id="profileentry-totaldurationmilliseconds"></a>`totalDurationMilliseconds(): float` | `float` | Convert total nanoseconds to milliseconds. | — |
| <a id="profileentry-averagedurationnanoseconds"></a>`averageDurationNanoseconds(): float` | `float` | Divide total nanoseconds by calls; externally constructed calls=0 is invalid for averaging. | DivisionByZeroError |
| <a id="profileentry-averagedurationmilliseconds"></a>`averageDurationMilliseconds(): float` | `float` | Convert the average nanoseconds to milliseconds. | DivisionByZeroError |

<a id="profiler"></a>
### `Omegaalfa\Utils\Profiler\Profiler`

[Source](Profiler.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="profiler-start"></a>`start(string $name): void` | `void` | Start a non-empty inactive name using hrtime and current memory usage. | InvalidArgumentException; LogicException |
| <a id="profiler-stop"></a>`stop(string $name): Omegaalfa\Utils\Profiler\Measurement` | `Omegaalfa\Utils\Profiler\Measurement` | Stop an active name, aggregate statistics and return a Measurement. | InvalidArgumentException; LogicException |
| <a id="profiler-measure"></a>`measure(string $name, callable $operation): mixed` | `mixed` | Start, invoke operation and stop in finally; return result or propagate failure. PHPDoc types: `$operation: callable(): TResult; return: TResult`. | InvalidArgumentException; LogicException; operation Throwable |
| <a id="profiler-isactive"></a>`isActive(string $name): bool` | `bool` | Check whether the non-empty name is currently measured. | InvalidArgumentException |
| <a id="profiler-get"></a>`get(string $name): ?Omegaalfa\Utils\Profiler\ProfileEntry` | `?Omegaalfa\Utils\Profiler\ProfileEntry` | Return aggregate ProfileEntry for a non-empty name, or null if not recorded. | InvalidArgumentException |
| <a id="profiler-all"></a>`all(): array` | `array` | Return name-keyed aggregate snapshots, not active measurements. PHPDoc types: `return: array<string, ProfileEntry>`. | — |
| <a id="profiler-slowest"></a>`slowest(int $limit = 10): array` | `array` | Return at most positive limit entries sorted by total duration descending; default 10. PHPDoc types: `return: list<ProfileEntry>`. | InvalidArgumentException |
| <a id="profiler-reset"></a>`reset(): void` | `void` | Clear active operations and recorded statistics for this instance. | — |

## How can I compose and verify these contracts?

Related modules: [Json](../Json/README.md), [Stream](../Stream/README.md).

Contracts exercised by existing tests: [ProfilerTest.php](../../tests/Profiler/ProfilerTest.php).

[API index](../../docs/API_REFERENCE.md) · [Operational limitations](../../docs/OPERATIONS.md).
