# Clock — Injectable wall-clock time

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Clock: Injectable wall-clock time" width="100%">

Supply current time as a Clock dependency so business rules can use a fixed instant or a calendar offset without sleeps.

## What does this module provide?

- Deterministic time-dependent rules.
- Composable immutable calendar offsets.

Test token expiration and scheduled billing boundaries with fixed instants instead of sleeps or global timezone mutation.

## What are the requirements?

PHP 8.4/8.5/8.6. The package requires mbstring even when this module does not call it directly. No external runtime packages. Install `omegaalfa/utils` as described in the [main README](../../README.md).

Native DateTimeImmutable and DateInterval. SystemClock uses the configured default timezone.

Save each example separately as `example.php` at the application root (containing `vendor/`) and run `php example.php` there. Examples use synthetic data and do not target real production directories. They also work in this checkout after `composer install`.

## Quick Start: how do I use Clock?

Deterministic expiration

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Clock\FrozenClock;
use Omegaalfa\Utils\Clock\Clock;

require getcwd() . '/vendor/autoload.php';

try {
    $clock = new FrozenClock(new DateTimeImmutable('2026-01-01T12:00:00+00:00'));
    $isExpired = static fn (DateTimeImmutable $expiresAt, Clock $clock): bool => $expiresAt <= $clock->now();
    var_export($isExpired(new DateTimeImmutable('2026-01-01T11:00:00+00:00'), $clock));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## How can I compose a calendar offset without mutating configuration?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Clock\FrozenClock;
use Omegaalfa\Utils\Clock\OffsetClock;

require getcwd() . '/vendor/autoload.php';

try {
    $base = new FrozenClock(new DateTimeImmutable('2026-01-01T12:00:00+00:00'));
    $offset = new DateInterval('PT2H');
    $clock = new OffsetClock($base, $offset);
    $offset->h = 10;
    if ($clock->now()->format('H:i') !== '14:00') {
        throw new LogicException('Offset was not defensively copied.');
    }
    echo $clock->now()->format(DATE_ATOM), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Which contracts and edge cases matter?

- FrozenClock returns the exact immutable instance supplied to its constructor. OffsetClock clones its DateInterval, then applies it to each result of the underlying clock.
- Offsets are calendar arithmetic, including timezone/DST rules. SystemClock is wall-clock time and does not promise monotonicity; use hrtime/Profiler for durations.

## Which practices should I follow or avoid?

- Inject Clock into expiration policies rather than constructing SystemClock inside each rule.
- Use explicit timezones for stored instants; do not model elapsed durations as calendar offsets blindly.

The exceptions below describe library behavior and the shown calls, not a closed list. TypeError, ValueError, OS/extension failures and user-code exceptions may propagate. Do not suppress I/O or invalid-data failures as success.

## What is the complete public API?

Signatures below come from the current code and preserve parameter names. `—` means no declared return (for example, a constructor), or no explicit exception in the failure column; native failures are still possible. PHPDoc refines arrays, callables and resources; it does not provide runtime schema validation. T denotes the target class and TResult the inferred operation result.

<a id="clock"></a>
### `Omegaalfa\Utils\Clock\Clock`

[Source](Clock.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="clock-now"></a>`now(): DateTimeImmutable` | `DateTimeImmutable` | Return a DateTimeImmutable representing the implementation's wall-clock instant. | implementation-specific Throwable |

<a id="frozenclock"></a>
### `Omegaalfa\Utils\Clock\FrozenClock`

[Source](FrozenClock.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="frozenclock-__construct"></a>`__construct(DateTimeImmutable $instant)` | `—` | Retain the supplied immutable instant without cloning. | — |
| <a id="frozenclock-now"></a>`now(): DateTimeImmutable` | `DateTimeImmutable` | Return the exact supplied DateTimeImmutable instance. | — |

<a id="offsetclock"></a>
### `Omegaalfa\Utils\Clock\OffsetClock`

[Source](OffsetClock.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="offsetclock-__construct"></a>`__construct(Omegaalfa\Utils\Clock\Clock $clock, DateInterval $offset)` | `—` | Retain clock and clone the supplied calendar interval. | — |
| <a id="offsetclock-now"></a>`now(): DateTimeImmutable` | `DateTimeImmutable` | Add the cloned interval to each current result of the underlying clock. | underlying Clock Throwable; native date errors |

<a id="systemclock"></a>
### `Omegaalfa\Utils\Clock\SystemClock`

[Source](SystemClock.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="systemclock-now"></a>`now(): DateTimeImmutable` | `DateTimeImmutable` | Construct current local wall-clock time using PHP default timezone; not monotonic. | native date errors |

## How can I compose and verify these contracts?

Related modules: [Identifier](../Identifier/README.md), [Profiler](../Profiler/README.md).

Contracts exercised by existing tests: [ClockTest.php](../../tests/Clock/ClockTest.php).

[API index](../../docs/API_REFERENCE.md) · [Operational limitations](../../docs/OPERATIONS.md).
