# Dto — Readonly data-transfer objects

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Dto: Readonly data-transfer objects" width="100%">

Define constructor-driven typed messages and create modified copies. Export is shallow and deliberately follows the existing Reflection visibility contract.

## What does this module provide?

- Constructor-enforced PHP types.
- Explicit reconstruction rather than in-place updates.

Pass typed messages between application layers and create narrowly scoped public response DTOs. Model sensitive internal state separately.

## What are the requirements?

PHP 8.4/8.5/8.6. The package requires mbstring even when this module does not call it directly. No external runtime packages. Install `omegaalfa/utils` as described in the [main README](../../README.md).

Extend the abstract readonly class with a readonly class; native Reflection and JsonSerializable are used.

Save each example separately as `example.php` at the application root (containing `vendor/`) and run `php example.php` there. Examples use synthetic data and do not target real production directories. They also work in this checkout after `composer install`.

## Quick Start: how do I use Dto?

Immutable order message

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Dto\DataTransferObject;
use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

final readonly class OrderMessage extends DataTransferObject
{
    public function __construct(public string $orderId, public int $units) {}
}

try {
    $dto = OrderMessage::fromArray(['orderId' => 'ORD-42', 'units' => 2]);
    $updated = $dto->with(['units' => 3]);
    if ($dto->units !== 2 || $updated->units !== 3) {
        throw new LogicException('Unexpected immutable update.');
    }
    echo Json::encode($updated), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## How can I verify the visibility risk before exporting?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Dto\DataTransferObject;

require getcwd() . '/vendor/autoload.php';

final readonly class InternalMessage extends DataTransferObject
{
    public function __construct(public string $label, private string $internal) {}
}

try {
    $message = new InternalMessage('visible', 'synthetic-internal-value');
    $data = $message->toArray();
    if (($data['internal'] ?? null) !== 'synthetic-internal-value') {
        throw new LogicException('Unexpected visibility contract.');
    }
    $public = ['label' => $message->label]; // Explicit response projection.
    var_export($public);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Which contracts and edge cases matter?

- fromArray forwards every key to the constructor using native argument unpacking. Unknown named arguments raise native Error unless accepted by a variadic constructor; missing/wrong arguments keep native exception types.
- toArray/jsonSerialize include initialized non-static properties visible to ReflectionObject: concrete private plus inherited protected/public. Ancestor-private and uninitialized properties are omitted. These methods can expose secrets.
- with reconstructs from the export plus replacements. Derived properties not accepted by the constructor can cause unknown-argument Error; omitted ancestor-private constructor inputs can cause ArgumentCountError.
- Readonly prevents reassignment of fields, not mutation of objects stored inside them. with is reconstruction, not cloning arbitrary initialization state.

## Which practices should I follow or avoid?

- Use dedicated public response DTOs with non-sensitive fields. Do not serialize a DTO merely because its sensitive fields are private.
- Keep exported property names aligned with constructor parameter names when using with.

The exceptions below describe library behavior and the shown calls, not a closed list. TypeError, ValueError, OS/extension failures and user-code exceptions may propagate. Do not suppress I/O or invalid-data failures as success.

## What is the complete public API?

Signatures below come from the current code and preserve parameter names. `—` means no declared return (for example, a constructor), or no explicit exception in the failure column; native failures are still possible. PHPDoc refines arrays, callables and resources; it does not provide runtime schema validation. T denotes the target class and TResult the inferred operation result.

<a id="datatransferobject"></a>
### `Omegaalfa\Utils\Dto\DataTransferObject`

[Source](DataTransferObject.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="datatransferobject-fromarray"></a>`static fromArray(array $data): static` | `static` | Forward all named data to the concrete constructor; native defaults, type and argument rules apply. PHPDoc types: `$data: array<string, mixed>`. | Error; TypeError; ArgumentCountError; constructor Throwable |
| <a id="datatransferobject-toarray"></a>`toArray(): array` | `array` | Shallow export of initialized non-static Reflection-visible properties, including non-public fields. PHPDoc types: `return: array<string, mixed>`. | ReflectionException |
| <a id="datatransferobject-with"></a>`with(array $changes): static` | `static` | Reconstruct using array_replace(export, changes); exported keys must be accepted by the constructor. PHPDoc types: `$changes: array<string, mixed>`. | ReflectionException; Error; TypeError; ArgumentCountError; constructor Throwable |
| <a id="datatransferobject-jsonserialize"></a>`jsonSerialize(): array` | `array` | Return the same shallow property export as toArray; not a secret-filtering boundary. PHPDoc types: `return: array<string, mixed>`. | ReflectionException |

## How can I compose and verify these contracts?

Related modules: [Json](../Json/README.md), [Arr](../Arr/README.md).

Contracts exercised by existing tests: [DataTransferObjectTest.php](../../tests/Dto/DataTransferObjectTest.php).

[API index](../../docs/API_REFERENCE.md) · [Operational limitations](../../docs/OPERATIONS.md).
