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

load() reads a file or a directory containing .env; the current directory is the default. Optional missing files are ignored, while required files must exist. Files are limited to 1 MiB. A canonical-path cache and shared lock prevent reapplying a cached file. Precedence is ENV, getenv(), then SERVER; overwrite is disabled by default. getInt() accepts valid integers including leading zeros and rejects overflow; defaults apply only when a value is missing, not invalid.

## Errors and limitations

InvalidArgumentException is thrown for syntax, names, or incompatible getters; RuntimeException for required-file absence, non-scalar values, or unsafe I/O. Treat .env as trusted configuration, not user input. Use strictPermissions:true and chmod 600 on POSIX; permission checks are skipped on Windows. There is no variable interpolation or full shell parser.

## API reference

The [complete API reference](../../docs/API_REFERENCE.md) lists declared methods, named parameters, defaults, types, public properties, and PHPDoc annotations. See also the [module source](.) and [operational limitations](../../docs/OPERATIONS.md).
