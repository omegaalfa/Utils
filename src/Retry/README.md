# Retry — Bounded synchronous retries

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Retry: Bounded synchronous retries" width="100%">

Retry transient operations with a total attempt budget, exponential delays, optional jitter and explicit failure callbacks.

## What does this module provide?

- Bounded attempts and backoff.
- Injectable deterministic sleeping and failure decisions.

Repeat idempotent reads after classified transport failures. Put a timeout inside each external operation and preserve idempotency for writes.

## What are the requirements?

PHP 8.4/8.5/8.6. The package requires mbstring even when this module does not call it directly. No external runtime packages. Install `omegaalfa/utils` as described in the [main README](../../README.md).

Native Throwable handling; usleep by default and random_int when jitter is enabled. A custom sleeper receives milliseconds.

Save each example separately as `example.php` at the application root (containing `vendor/`) and run `php example.php` there. Examples use synthetic data and do not target real production directories. They also work in this checkout after `composer install`.

## Quick Start: how do I use Retry?

Recover from one transient failure

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Retry\Retry;

require getcwd() . '/vendor/autoload.php';

try {
    $calls = 0;
    $value = Retry::attempt(static function () use (&$calls): string {
        if (++$calls === 1) { throw new RuntimeException('Synthetic transient transport failure.'); }
        return 'ORD-42';
    }, attempts: 2, retryOn: [RuntimeException::class]);
    echo $value, PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## How can I verify a backoff schedule without sleeping?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Retry\Retry;

require getcwd() . '/vendor/autoload.php';

try {
    $calls = 0; $delays = [];
    $value = Retry::attempt(static function () use (&$calls): int {
        if (++$calls < 3) { throw new RuntimeException('Temporary unavailability.'); }
        return 42;
    }, attempts: 3, delayMilliseconds: 10, multiplier: 2.0,
       retryOn: [Exception::class],
       sleeper: static function (int $milliseconds) use (&$delays): void { $delays[] = $milliseconds; });
    if ($delays !== [10, 20] || $value !== 42) { throw new LogicException('Unexpected retry schedule.'); }
    var_export($delays);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Advanced: How can I cancel retry using a failure predicate?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Retry\Retry;

require getcwd() . '/vendor/autoload.php';

try {
    $failures = [];
    try {
        Retry::attempt(static fn (): never => throw new RuntimeException('Non-transient rejection.'),
            attempts: 3, retryOn: [Exception::class],
            shouldRetry: static fn (Throwable $failure, int $attempt): bool => false,
            onFailure: static function (Throwable $failure, int $attempt, bool $retry) use (&$failures): void {
                $failures[] = [$attempt, $retry];
            });
    } catch (RuntimeException $expected) {
        if ($failures !== [[1, false]]) { throw new LogicException('Cancellation was ignored.'); }
        echo 'Stopped after the first rejected attempt.', PHP_EOL;
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Which contracts and edge cases matter?

- attempts includes the first execution. Default retryOn is [Throwable::class], so Error and TypeError are retried; use retryOn:[Exception::class] to exclude them.
- shouldRetry runs only for eligible failures with attempts remaining. onFailure runs for every caught failure with a retry decision, including terminal failures.
- Delay grows with ceil and is capped; zero initial delay stays zero. Jitter selects an inclusive 0..delay value. Native microsecond conversion overflow is rejected; injected sleepers retain millisecond values.
- The terminal operation exception is rethrown unchanged. Exceptions from shouldRetry/onFailure/sleeper propagate and may replace it; no rollback, deadline or cancellation is provided.

## Which practices should I follow or avoid?

- Retry only transient failures of idempotent operations, or supply an application idempotency key. Do not retry authorization or validation failures blindly.
- Use an injected sleeper to verify schedules without actual waiting; attempts alone do not bound operation execution time.

The exceptions below describe library behavior and the shown calls, not a closed list. TypeError, ValueError, OS/extension failures and user-code exceptions may propagate. Do not suppress I/O or invalid-data failures as success.

## What is the complete public API?

Signatures below come from the current code and preserve parameter names. `—` means no declared return (for example, a constructor), or no explicit exception in the failure column; native failures are still possible. PHPDoc refines arrays, callables and resources; it does not provide runtime schema validation. T denotes the target class and TResult the inferred operation result.

<a id="retry"></a>
### `Omegaalfa\Utils\Retry\Retry`

[Source](Retry.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="retry-attempt"></a>`static attempt(callable $operation, int $attempts = 3, int $delayMilliseconds = 0, float $multiplier = 2.0, bool $jitter = false, array $retryOn = array (   0 => 'Throwable', ), ?callable $shouldRetry = null, ?callable $onFailure = null, int $maxDelayMilliseconds = 60000, ?callable $sleeper = null): mixed` | `mixed` | Call operation up to attempts; apply class/predicate filtering, failure callbacks and capped millisecond backoff; return its successful value. PHPDoc types: `$operation: callable(): TResult; $retryOn: list<string>; $shouldRetry: null\|callable(Throwable, int): bool; $onFailure: null\|callable(Throwable, int, bool): void; $sleeper: null\|callable(int): void; return: TResult`. | InvalidArgumentException; operation/callback/sleeper Throwable; Random\RandomException |

## How can I compose and verify these contracts?

Related modules: [Process](../Process/README.md), [Clock](../Clock/README.md).

Contracts exercised by existing tests: [RetryTest.php](../../tests/Retry/RetryTest.php).

[API index](../../docs/API_REFERENCE.md) · [Operational limitations](../../docs/OPERATIONS.md).
