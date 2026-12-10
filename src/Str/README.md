# Text and byte utilities

[English](README.md) | [Português (Brasil)](../../docs/pt-BR/modules/Str.md)

This `omegaalfa/utils` component supports PHP 8.4, 8.5, and 8.6 and has no external runtime packages. See the [main README](../../README.md) for installation and extension requirements.

## Usage

Save this example as `example.php` at the application root (the directory containing `vendor/`) and run `php example.php` there. It also works in this checkout after `composer install`.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Str\Str;

require getcwd() . '/vendor/autoload.php';

try {
    echo Str::slugify('Olá, São Paulo!'), PHP_EOL;
    echo Str::truncate('Olá mundo', 3), PHP_EOL;
    echo Str::mask('4111111111111111', '*', 6, 6), PHP_EOL;
    echo Str::maskUtf8('Olá mundo', '*', 0, 3), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Contracts to preserve

contains()/startsWith()/endsWith() use native string operations. Slug transliteration uses a limited map and does not require ext-intl; unsupported scripts may be removed. The divider is one byte and non-alphanumeric ASCII. truncate() counts UTF-8 characters and may append a suffix beyond the requested length. random() returns the requested number of hexadecimal characters. mask() works in bytes; maskUtf8() works in UTF-8 characters.

## Errors and limitations

InvalidArgumentException is thrown for negative lengths or invalid masks; negative indexes are accepted by mask()/maskUtf8(). RuntimeException may occur if the slug regex fails; RandomException may propagate. mbstring is required. Do not treat slugs as sanitization, short random strings as strong secrets, or masking as secure deletion.

## API reference

The [complete API reference](../../docs/API_REFERENCE.md) lists declared methods, named parameters, defaults, types, public properties, and PHPDoc annotations. See also the [module source](.) and [operational limitations](../../docs/OPERATIONS.md).
