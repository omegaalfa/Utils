# JSON encoding and decoding

[English](README.md) | [Português (Brasil)](../../docs/pt-BR/modules/Json.md)

This `omegaalfa/utils` component supports PHP 8.4, 8.5, and 8.6 and has no external runtime packages. See the [main README](../../README.md) for installation and extension requirements.

## Usage

Save this example as `example.php` at the application root (the directory containing `vendor/`) and run `php example.php` there. It also works in this checkout after `composer install`.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

try {
    $raw = '{"name":"Ada"}';
    try {
        $data = Json::decode($raw);
        echo Json::encode($data, JSON_UNESCAPED_UNICODE), PHP_EOL;
    } catch (JsonException $error) {
        fwrite(STDERR, 'JSON inválido: ' . $error->getMessage() . PHP_EOL);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Contracts to preserve

decode() parses once and returns arrays/objects in associative mode by default; scalar and null JSON are valid. encode() enables exception flags; JSON_PARTIAL_OUTPUT_ON_ERROR can take precedence and return partial output (for example, NAN can become 0). The default depth is 512. isValid() delegates to native json_validate().

## Errors and limitations

JsonException is thrown for encoding/decoding failures when configured; native JSON UTF-8 and depth behavior applies. There is no schema validation or input-size limit.

## API reference

The [complete API reference](../../docs/API_REFERENCE.md) lists declared methods, named parameters, defaults, types, public properties, and PHPDoc annotations. See also the [module source](.) and [operational limitations](../../docs/OPERATIONS.md).
