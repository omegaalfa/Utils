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

## Sensitive data and operational limits

Library-generated exception messages omit command arguments and executable
paths, including on startup, timeout, and output-limit failures. Exception types
are unchanged. This does not redact exception traces, OS process listings,
child-process diagnostics, or returned data. Avoid logging complete exceptions
or results containing credentials. `ProcessResult::command()`, stdout, and
stderr retain their original contents, including on non-zero exit.

Output capture is unlimited by default (`maxOutputBytes: null`). Temporary files
consume disk while the child runs; both streams are materialized in memory on
completion. A configured per-stream limit is checked by polling and can overshoot.
Timeout/output-limit termination targets the direct child, not a process group;
descendants can survive. This is not an OS resource quota or a sandbox.
