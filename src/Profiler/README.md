# Lightweight profiling

[English](README.md) | [Português (Brasil)](../../docs/pt-BR/modules/Profiler.md)

This `omegaalfa/utils` component supports PHP 8.4, 8.5, and 8.6 and has no external runtime packages. See the [main README](../../README.md) for installation and extension requirements.

## Usage

Save this example as `example.php` at the application root (the directory containing `vendor/`) and run `php example.php` there. It also works in this checkout after `composer install`.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Profiler\Profiler;

require getcwd() . '/vendor/autoload.php';

try {
    $profiler = new Profiler();
    $result = $profiler->measure('serialize', static fn (): string => json_encode(['name' => 'Ada'], JSON_THROW_ON_ERROR));
    $entry = $profiler->get('serialize');
    echo $result, PHP_EOL;
    printf("Chamadas: %d; total: %.3f ms\n", $entry?->calls ?? 0, $entry?->totalDurationMilliseconds() ?? 0.0);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Contracts to preserve

Snapshots use hrtime() and memory_get_usage(). measure() returns the callback result and records in finally, including when the callback throws. Names are validated; completed snapshots can be listed and sorted by slowest duration with a limit. Memory deltas may be negative and are neither peak memory, RSS, nor child-process memory.

## Errors and limitations

InvalidArgumentException is thrown for invalid names or limits. Exceptions from measured callbacks propagate.

## API reference

The [complete API reference](../../docs/API_REFERENCE.md) lists declared methods, named parameters, defaults, types, public properties, and PHPDoc annotations. See also the [module source](.) and [operational limitations](../../docs/OPERATIONS.md).
