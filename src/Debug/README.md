# Value inspection

[English](README.md) | [Português (Brasil)](../../docs/pt-BR/modules/Debug.md)

This `omegaalfa/utils` component supports PHP 8.4, 8.5, and 8.6 and has no external runtime packages. See the [main README](../../README.md) for installation and extension requirements.

## Usage

Save this example as `example.php` at the application root (the directory containing `vendor/`) and run `php example.php` there. It also works in this checkout after `composer install`.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Debug\Debug;

require getcwd() . '/vendor/autoload.php';

try {
    Debug::dump(['name' => 'Ada', 'active' => true]);
    Debug::ss('Execução continua.');
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Contracts to preserve

dump()/ss() print and continue; dd() prints and exits with status 1. Calls without arguments produce no output. When PHP_SAPI is not cli, dumped values are captured and HTML-escaped with ENT_QUOTES | ENT_SUBSTITUTE and UTF-8. Invalid UTF-8 bytes are replaced. The internal output buffer is cleaned in finally, including when dumping throws; outer buffers remain active. CLI/text output retains native var_dump behavior. OMEGA_DEBUG_COLORS can force ANSI colors; NO_COLOR takes precedence. Global helpers are opt-in.

## Errors and limitations

HTML escaping prevents injected markup from being interpreted as HTML, but does not redact secrets or object internals. Use only during development. Capturing HTML dumps requires memory proportional to their output. Object __debugInfo() callbacks can have side effects or fail; fatal engine errors are not recoverable exceptions.

## API reference

The [complete API reference](../../docs/API_REFERENCE.md) lists declared methods, named parameters, defaults, types, public properties, and PHPDoc annotations. See also the [module source](.) and [operational limitations](../../docs/OPERATIONS.md).
