# Process execution

[English](README.md) | [Português (Brasil)](../../docs/pt-BR/modules/Process.md)

This `omegaalfa/utils` component supports PHP 8.4, 8.5, and 8.6 and has no external runtime packages. See the [main README](../../README.md) for installation and extension requirements.

## Usage

Save this example as `example.php` at the application root (the directory containing `vendor/`) and run `php example.php` there. It also works in this checkout after `composer install`.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Process\Process;

require getcwd() . '/vendor/autoload.php';

try {
    $result = Process::run([PHP_BINARY, '-r', 'echo "ok";'], timeoutSeconds: 5.0, maxOutputBytes: 4096);
    if (!$result->successful()) {
        throw new RuntimeException($result->stderr());
    }
    echo $result->stdout(), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Contracts to preserve

Commands are non-empty argument vectors with no empty or NUL-containing arguments; no shell is invoked. stdin is closed, stdout and stderr are captured separately through temporary streams. The default timeout is 60 seconds; accepted timeouts are finite positive values or null. Output limits are checked while polling and may be exceeded slightly; captured output is materialized in memory. Poll interval is 10 ms.

## Errors and limitations

InvalidArgumentException is thrown for invalid commands/options; RuntimeException for process startup and I/O failures. proc_open must be available. This is not a sandbox and does not control descendant processes.

## API reference

The [complete API reference](../../docs/API_REFERENCE.md) lists declared methods, named parameters, defaults, types, public properties, and PHPDoc annotations. See also the [module source](.) and [operational limitations](../../docs/OPERATIONS.md).
