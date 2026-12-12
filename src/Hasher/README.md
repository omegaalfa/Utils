# Password hashing and HMAC

[English](README.md) | [Português (Brasil)](../../docs/pt-BR/modules/Hasher.md)

This `omegaalfa/utils` component supports PHP 8.4, 8.5, and 8.6 and has no external runtime packages. See the [main README](../../README.md) for installation and extension requirements.

## Usage

Save this example as `example.php` at the application root (the directory containing `vendor/`) and run `php example.php` there. It also works in this checkout after `composer install`.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Hasher\Hasher;

require getcwd() . '/vendor/autoload.php';

try {
    $password = 'example-passphrase';
    $hash = Hasher::passwordHash($password, PASSWORD_DEFAULT, ['cost' => 4]);
    var_export(Hasher::passwordVerify($password, $hash));
    $body = '{"event":"created"}';
    $key = 'example-only-secret';
    $signature = Hasher::hmac($body, $key);
    var_export(Hasher::hmacVerify($body, $key, $signature));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Contracts to preserve

The component uses PHP native password-hashing functions. The low cost in the example is for demonstration only. HMAC signs the exact payload bytes using the provided key; only empty keys are rejected; non-empty binary keys, including NUL bytes, are passed unchanged to hash_hmac(). equals() uses hash_equals() and compares raw binary values.

## Errors and limitations

InvalidArgumentException is thrown for invalid algorithms or keys; native password_hash option errors may propagate. Timing-safe comparison does not make the whole application constant-time. Protect secrets and add replay protection to webhook protocols.

## API reference

The [complete API reference](../../docs/API_REFERENCE.md) lists declared methods, named parameters, defaults, types, public properties, and PHPDoc annotations. See also the [module source](.) and [operational limitations](../../docs/OPERATIONS.md).
