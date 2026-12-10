# Injectable clocks

[English](README.md) | [Português (Brasil)](../../docs/pt-BR/modules/Clock.md)

This `omegaalfa/utils` component supports PHP 8.4, 8.5, and 8.6 and has no external runtime packages. See the [main README](../../README.md) for installation and extension requirements.

## Usage

Save this example as `example.php` at the application root (the directory containing `vendor/`) and run `php example.php` there. It also works in this checkout after `composer install`.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Clock\FrozenClock;
use Omegaalfa\Utils\Clock\OffsetClock;

require getcwd() . '/vendor/autoload.php';

try {
    $base = new FrozenClock(new DateTimeImmutable('2026-08-01 10:00:00 UTC'));
    $clock = new OffsetClock($base, new DateInterval('PT30M'));
    echo $clock->now()->format(DATE_ATOM), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Contracts to preserve

Clock::now() returns DateTimeImmutable. SystemClock reads the wall clock; FrozenClock keeps the same immutable instant; OffsetClock defensively copies DateInterval and applies add() to its injected clock. Offsets can be composed. This is not a monotonic clock or a sleeper; use hrtime() for durations.

## Errors and limitations

Native DateTime/DateInterval errors propagate without custom wrapping.

## API reference

The [complete API reference](../../docs/API_REFERENCE.md) lists declared methods, named parameters, defaults, types, public properties, and PHPDoc annotations. See also the [module source](.) and [operational limitations](../../docs/OPERATIONS.md).
