# Arrays with dot paths

[English](README.md) | [Português (Brasil)](../../docs/pt-BR/modules/Arr.md)

This `omegaalfa/utils` component supports PHP 8.4, 8.5, and 8.6 and has no external runtime packages. See the [main README](../../README.md) for installation and extension requirements.

## Usage

Save this example as `example.php` at the application root (the directory containing `vendor/`) and run `php example.php` there. It also works in this checkout after `composer install`.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Arr\Arr;

require getcwd() . '/vendor/autoload.php';

try {
    $data = ['user' => ['name' => 'Ada', 'active' => null]];
    echo Arr::get($data, 'user.name'), PHP_EOL;
    var_export(Arr::has($data, 'user.active'));
    $next = Arr::set($data, 'user.age', 36);
    var_export(Arr::forget($next, 'user.active'));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Contracts to preserve

get()/has() accept an array at the root; nested levels may also be ArrayAccess values or objects with public properties. An existing null differs from a missing key. pluck() preserves keys; set()/forget() return new arrays and replace scalar intermediate values as needed. Empty paths, NUL bytes, and empty segments are invalid. groupBy() requires a string or integer result key (including callback results); strings/integers are paths, while callbacks must be non-string callables. dot()/undot() do not guarantee a round trip for keys that already contain dots.

## Errors and limitations

InvalidArgumentException is thrown for invalid paths and grouping keys. Exceptions from callbacks and ArrayAccess implementations propagate.

## API reference

The [complete API reference](../../docs/API_REFERENCE.md) lists declared methods, named parameters, defaults, types, public properties, and PHPDoc annotations. See also the [module source](.) and [operational limitations](../../docs/OPERATIONS.md).
