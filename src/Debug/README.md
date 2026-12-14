# Debug — Development dumps with SAPI-aware output

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Debug: Development dumps with SAPI-aware output" width="100%">

Inspect one or more PHP values with numbered headers; choose non-terminating dumps or an explicit failure exit.

## What does this module provide?

- Numbered variadic dumps.
- SAPI-aware HTML escaping and CLI color controls.

Inspect synthetic reproductions of production failures in a controlled development environment. Production traffic should use reviewed, redacted diagnostics instead.

## What are the requirements?

PHP 8.4/8.5/8.6. The package requires mbstring even when this module does not call it directly. No external runtime packages. Install `omegaalfa/utils` as described in the [main README](../../README.md).

Native var_dump and output buffering. Optional global functions require helpers/debug.php explicitly.

Save each example separately as `example.php` at the application root (containing `vendor/`) and run `php example.php` there. Examples use synthetic data and do not target real production directories. They also work in this checkout after `composer install`.

## Quick Start: how do I use Debug?

Inspect a synthetic payload

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Debug\Debug;

require getcwd() . '/vendor/autoload.php';

try {
    Debug::dump(['order' => 'ORD-42', 'units' => 2], 'validation stage');
    echo 'Execution continues.', PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## How can I capture a local diagnostic without dumping credentials?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Debug\Debug;
use Omegaalfa\Utils\Arr\Arr;

require getcwd() . '/vendor/autoload.php';

try {
    $context = ['job' => 'import', 'records' => 12, 'credential' => 'synthetic-only'];
    ob_start();
    try {
        Debug::ss(Arr::only($context, ['job', 'records']));
        $diagnostic = ob_get_contents();
    } finally {
        ob_end_clean();
    }
    if (!is_string($diagnostic) || str_contains($diagnostic, 'synthetic-only')) {
        throw new LogicException('Unsafe diagnostic projection.');
    }
    echo $diagnostic;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Which contracts and edge cases matter?

- PHP_SAPI === cli uses native text output. Every other SAPI, including cli-server/phpdbg, uses HTML with ENT_QUOTES and ENT_SUBSTITUTE escaping in UTF-8.
- NO_COLOR takes precedence over OMEGA_DEBUG_COLORS=1. Otherwise CLI colors follow the stdout terminal check. dump with no values emits nothing; dd always exits 1.
- HTML capture releases its own buffer even if dumping raises an exception; an incomplete outer HTML fragment can already have been sent. User __debugInfo code can run and fail.

## Which practices should I follow or avoid?

- Keep dumps out of production responses and logs containing personal data or secrets; escaping prevents markup injection, not disclosure.
- Use dd only when terminating the process with status 1 is intentional.

The exceptions below describe library behavior and the shown calls, not a closed list. TypeError, ValueError, OS/extension failures and user-code exceptions may propagate. Do not suppress I/O or invalid-data failures as success.

## What is the complete public API?

Signatures below come from the current code and preserve parameter names. `—` means no declared return (for example, a constructor), or no explicit exception in the failure column; native failures are still possible. PHPDoc refines arrays, callables and resources; it does not provide runtime schema validation. T denotes the target class and TResult the inferred operation result.

<a id="debug"></a>
### `Omegaalfa\Utils\Debug\Debug`

[Source](Debug.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="debug-dump"></a>`static dump(mixed ...$values): void` | `void` | Dump every variadic value with numbered headers; SAPI decides text or escaped HTML; no values emits nothing. | var_dump / __debugInfo errors |
| <a id="debug-ss"></a>`static ss(mixed ...$values): void` | `void` | Non-terminating alias of dump with the same SAPI and buffer rules. | var_dump / __debugInfo errors |
| <a id="debug-dd"></a>`static dd(mixed ...$values): never` | `never` | Dump values and unconditionally terminate the process with exit status 1. | var_dump / __debugInfo errors; exit(1) |

## How can I compose and verify these contracts?

Related modules: [Cli](../Cli/README.md), [Helpers](../Helpers/README.md).

Contracts exercised by existing tests: [DebugTest.php](../../tests/Debug/DebugTest.php).

[API index](../../docs/API_REFERENCE.md) · [Operational limitations](../../docs/OPERATIONS.md).
