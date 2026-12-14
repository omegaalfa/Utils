# Hasher — Password hashes and keyed signatures

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Hasher: Password hashes and keyed signatures" width="100%">

Use native password storage and HMAC primitives through explicit typed operations; compare expected and received signatures with hash_equals.

## What does this module provide?

- Native password algorithms and rehash checks.
- Binary-safe HMAC and expected-first comparison.

Store login password hashes and verify webhook signatures over exact request bytes. Keep signing keys outside the repository.

## What are the requirements?

PHP 8.4/8.5/8.6. The package requires mbstring even when this module does not call it directly. No external runtime packages. Install `omegaalfa/utils` as described in the [main README](../../README.md).

Native hash/password functions; available password algorithms depend on the PHP build (inspect password_algos).

Save each example separately as `example.php` at the application root (containing `vendor/`) and run `php example.php` there. Examples use synthetic data and do not target real production directories. They also work in this checkout after `composer install`.

## Quick Start: how do I use Hasher?

Verify a stored password hash

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Hasher\Hasher;

require getcwd() . '/vendor/autoload.php';

try {
    $hash = Hasher::passwordHash('synthetic-example-password');
    if (!Hasher::passwordVerify('synthetic-example-password', $hash)) {
        throw new LogicException('Password verification failed.');
    }
    var_export(Hasher::passwordNeedsRehash($hash));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## How can I sign exact JSON bytes with a binary key?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Hasher\Hasher;
use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

try {
    $key = random_bytes(32); // Demo only: production must reuse a securely stored key.
    $body = Json::encode(['event' => 'order.created', 'id' => 'ORD-42']);
    $signature = Hasher::hmac($body, $key);
    if (!Hasher::hmacVerify($body, $key, $signature)) {
        throw new RuntimeException('Signature mismatch.');
    }
    echo 'Signature verified.', PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Which contracts and edge cases matter?

- HMAC keys are binary-safe, including NUL, but must not be empty. Algorithm must occur in hash_hmac_algos. Raw and hexadecimal signatures are different formats.
- Password options and failures follow native PHP after algorithm validation. PASSWORD_DEFAULT may change between PHP versions; store the complete hash and check rehash on successful login.
- equals delegates to hash_equals with expected value first. Do not infer protection against timing differences caused by different lengths or surrounding application logic.

## Which practices should I follow or avoid?

- Load a persistent HMAC key from trusted configuration; rotating it invalidates existing signatures unless your protocol supports key versions.
- Do not use HMAC as encryption or a fast hash for password storage. Do not log plaintext passwords or keys.

The exceptions below describe library behavior and the shown calls, not a closed list. TypeError, ValueError, OS/extension failures and user-code exceptions may propagate. Do not suppress I/O or invalid-data failures as success.

## What is the complete public API?

Signatures below come from the current code and preserve parameter names. `—` means no declared return (for example, a constructor), or no explicit exception in the failure column; native failures are still possible. PHPDoc refines arrays, callables and resources; it does not provide runtime schema validation. T denotes the target class and TResult the inferred operation result.

<a id="hasher"></a>
### `Omegaalfa\Utils\Hasher\Hasher`

[Source](Hasher.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="hasher-passwordhash"></a>`static passwordHash(string $password, string $algorithm = Omegaalfa\Utils\Hasher\PASSWORD_DEFAULT, array $options = []): string` | `string` | Hash password with a supported native algorithm and algorithm-specific options. PHPDoc types: `$options: array<string, mixed>`. | InvalidArgumentException; native ValueError/Error |
| <a id="hasher-passwordverify"></a>`static passwordVerify(string $password, string $hash): bool` | `bool` | Verify plaintext against a stored native password hash; mismatch returns false. | native password API errors |
| <a id="hasher-passwordneedsrehash"></a>`static passwordNeedsRehash(string $hash, string $algorithm = Omegaalfa\Utils\Hasher\PASSWORD_DEFAULT, array $options = []): bool` | `bool` | Check hash parameters against the selected supported algorithm/options. PHPDoc types: `$options: array<string, mixed>`. | InvalidArgumentException; native password API errors |
| <a id="hasher-hmac"></a>`static hmac(string $payload, string $key, string $algorithm = 'sha256', bool $raw = false): string` | `string` | Sign exact payload/key bytes; key must be non-empty and algorithm supported; raw selects binary output. | InvalidArgumentException |
| <a id="hasher-hmacverify"></a>`static hmacVerify(string $payload, string $key, string $signature, string $algorithm = 'sha256', bool $raw = false): bool` | `bool` | Recompute in the chosen format and compare expected signature first using equals. | InvalidArgumentException |
| <a id="hasher-equals"></a>`static equals(string $known, string $given): bool` | `bool` | Delegate expected known and received given bytes to hash_equals; unequal lengths fail. | — |

## How can I compose and verify these contracts?

Related modules: [EnvLoader](../EnvLoader/README.md), [Json](../Json/README.md).

Contracts exercised by existing tests: [HasherTest.php](../../tests/Hasher/HasherTest.php).

[API index](../../docs/API_REFERENCE.md) · [Operational limitations](../../docs/OPERATIONS.md).
