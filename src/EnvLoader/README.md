# Environment configuration

[English](README.md) | [Português (Brasil)](../../docs/pt-BR/modules/EnvLoader.md)

This `omegaalfa/utils` component supports PHP 8.4, 8.5, and 8.6 and has no external runtime packages. See the [main README](../../README.md) for installation and extension requirements.

## Usage

Save this example as `example.php` at the application root (the directory containing `vendor/`) and run `php example.php` there. It also works in this checkout after `composer install`.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\EnvLoader\EnvLoader;

require getcwd() . '/vendor/autoload.php';

try {
    $_ENV['EXAMPLE_PORT'] = '0008080';
    try {
        echo EnvLoader::getInt('EXAMPLE_PORT', 80), PHP_EOL;
        echo EnvLoader::get('EXAMPLE_MISSING', 'fallback'), PHP_EOL;
    } finally {
        unset($_ENV['EXAMPLE_PORT']);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Contracts to preserve

load() reads a file or a directory containing .env; the current directory is the default. Optional missing files are ignored, while required files must exist. Files are limited to 1 MiB. Successful loads are cached by canonical path; file reading uses a shared lock. Precedence is $_ENV, getenv(), then $_SERVER; overwrite is disabled by default. getInt() accepts valid integers including leading zeros and rejects overflow; defaults apply only when a value is missing, not invalid.

## Errors and limitations

InvalidArgumentException is thrown for syntax, names, or incompatible getters; RuntimeException for required-file absence, non-scalar values, or unsafe I/O. Treat .env as trusted configuration, not user input. Use strictPermissions:true and chmod 600 on POSIX; permission checks are skipped on Windows. There is no variable interpolation or full shell parser.

## API reference

The [complete API reference](../../docs/API_REFERENCE.md) lists declared methods, named parameters, defaults, types, public properties, and PHPDoc annotations. See also the [module source](.) and [operational limitations](../../docs/OPERATIONS.md).

## Presence, required values, and repeated loads

`has()` reports an available scalar, including an empty string. With an empty
value, `has()` is true and `get($key, 'fallback')` returns `''`; `require()`
throws RuntimeException. `require()` accepts `'0'`, boolean false (converted to
`'0'`), and whitespace without trimming. Missing or non-scalar values are not
usable required values; invalid key names raise InvalidArgumentException.

`overwrite: true` permits replacing existing variables when a file is first
loaded successfully. It does not bypass the per-process canonical-path cache:
subsequent calls do not re-read file edits, restore changed variables, or apply
variables skipped during the first load. Loading a directory and its `.env`
file addresses the same cache entry. A different canonical file can supply new
values with overwrite enabled. No cache reset or force-reload API is provided.
