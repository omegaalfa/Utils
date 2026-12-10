# Identifiers

[English](README.md) | [Português (Brasil)](../../docs/pt-BR/modules/Identifier.md)

This `omegaalfa/utils` component supports PHP 8.4, 8.5, and 8.6 and has no external runtime packages. See the [main README](../../README.md) for installation and extension requirements.

## Usage

Save this example as `example.php` at the application root (the directory containing `vendor/`) and run `php example.php` there. It also works in this checkout after `composer install`.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Identifier\Uuid;
use Omegaalfa\Utils\Identifier\Ulid;

require getcwd() . '/vendor/autoload.php';

try {
    $uuid = Uuid::v7(1700000000000);
    $ulid = Ulid::generate(1700000000000);
    echo $uuid, PHP_EOL, $ulid, PHP_EOL;
    var_export([Uuid::timestamp($uuid), Ulid::timestamp($ulid)]);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Contracts to preserve

Timestamps use milliseconds in the range 0..2^48−1, defaulting to wall-clock time. UUID accepts versions 1–8 with the RFC variant; timestamp extraction requires version 7. ULIDs use 26 uppercase Crockford Base32 characters. Lowercase, ambiguous characters, and overflow are rejected. Randomness comes from random_bytes(); generation is not monotonic.

## Errors and limitations

InvalidArgumentException is thrown for malformed identifiers or out-of-range timestamps; RandomException may propagate. The timestamp range assumes 64-bit PHP integers.

## API reference

The [complete API reference](../../docs/API_REFERENCE.md) lists declared methods, named parameters, defaults, types, public properties, and PHPDoc annotations. See also the [module source](.) and [operational limitations](../../docs/OPERATIONS.md).
