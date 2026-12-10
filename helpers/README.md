# Optional global helpers

[English](README.md) | [Português (Brasil)](../docs/pt-BR/modules/helpers.md)

Helpers are opt-in: Composer registers PSR-4 only. Save the example as
`example.php` at the application root containing `vendor/`, then run
`php example.php` there.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Str\Str;

require getcwd() . '/vendor/autoload.php';

try {
    $packageRoot = dirname((new ReflectionClass(Str::class))->getFileName(), 3);
    require_once $packageRoot . '/helpers/functions.php';
    echo slugify('Olá, São Paulo!'), PHP_EOL;
    echo arrayToJson(['name' => 'Ada'], throw: true), PHP_EOL;
    var_export(jsonToArray('{"active":true}', throw: true));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

In an installed application, you can also include
`vendor/omegaalfa/utils/helpers/functions.php` directly; global Debug helpers
are in `vendor/omegaalfa/utils/helpers/debug.php`. Each function is defined
only if its name does not already exist, so an existing global function keeps
its current implementation.

## Contracts and failure behavior

- `slugify()` delegates to `Str::slugify()`; `removerAcentos()` uses a limited
  Latin map and removes characters outside ASCII, digits, and whitespace. It is
  not full Unicode transliteration.
- `normalizarEspacos()` collapses Unicode whitespace; invalid UTF-8 receives
  trimming only.
- `filter_validate_int/float/email` return null for invalid values; filters do
  not sanitize. Email is trimmed. `FILTER_VALIDATE_INT` does not share
  `EnvLoader::getInt()` leading-zero normalization.
- `filter_validate_sql()` accepts a simple ASCII identifier; it does not make SQL
  safe. Use an identifier allowlist and prepared statements for values.
- `arrayToJson()` returns null on failure; `throw:true` propagates JsonException.
- `jsonToArray()` requires an object/array at the root and returns null for an
  error or scalar; `throw:true` propagates JsonException or
  UnexpectedValueException. Do not validate by decoding twice.
- `timestamp()` defaults to America/Sao_Paulo and `Y-m-d H:i:s`; it does not
  change the global timezone. An invalid timezone raises native
  DateTimeZone exceptions.
- `dump_debug()/ss()` print; `dd()` exits with status 1. Do not use Debug with
  secrets or untrusted input in HTML responses.

Exact signatures and types for all 13 helpers are in the [API reference](../docs/API_REFERENCE.md). See the [main README](../README.md) for requirements and [operational limits](../docs/OPERATIONS.md).
