# Retries with backoff

[English](README.md) | [Português (Brasil)](../../docs/pt-BR/modules/Retry.md)

This `omegaalfa/utils` component supports PHP 8.4, 8.5, and 8.6 and has no external runtime packages. See the [main README](../../README.md) for installation and extension requirements.

## Usage

Save this example as `example.php` at the application root (the directory containing `vendor/`) and run `php example.php` there. It also works in this checkout after `composer install`.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Retry\Retry;

require getcwd() . '/vendor/autoload.php';

try {
    $count = 0;
    $value = Retry::attempt(operation: static function () use (&$count): string {
        if (++$count < 2) {
            throw new RuntimeException('Falha transitória de exemplo.');
        }
        return 'ok';
    }, attempts: 3, retryOn: [RuntimeException::class]);
    echo $value, PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Contracts to preserve

The attempt count includes the first call. Delay starts at zero; multiplier must be finite and at least 1; jitter is between zero and delay; maxDelay must be non-negative and at least the initial delay. retryOn must contain throwable classes. Hooks receive 1-based attempt numbers; the original exception is rethrown after exhaustion. onFailure receives whether another retry will occur. An injected sleeper receives milliseconds; native sleeping uses microseconds with overflow validation. Zero delay does not call the sleeper. The cap applies per interval, not to total duration.

## Errors and limitations

InvalidArgumentException is thrown for invalid configuration or native delay overflow. Operation, filter, hook, and sleeper exceptions propagate; hook failure can replace the original failure. There is no cancellation or operation timeout. Retry only idempotent actions or actions protected by an idempotency key.

## API reference

The [complete API reference](../../docs/API_REFERENCE.md) lists declared methods, named parameters, defaults, types, public properties, and PHPDoc annotations. See also the [module source](.) and [operational limitations](../../docs/OPERATIONS.md).

## Which failures are retried?

The default remains `retryOn: [\Throwable::class]`, including Error and TypeError.
Use `retryOn: [\Exception::class]` to retry exceptions while letting Error
subclasses propagate after one call. This narrows eligibility; attempts, hooks,
delays, and the original exception remain governed by the existing contract.
Retry only operations that are safe to repeat; an Error may indicate a programming
fault that retries cannot resolve.
