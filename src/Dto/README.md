# Readonly data transfer objects

[English](README.md) | [Português (Brasil)](../../docs/pt-BR/modules/Dto.md)

This `omegaalfa/utils` component supports PHP 8.4, 8.5, and 8.6 and has no external runtime packages. See the [main README](../../README.md) for installation and extension requirements.

## Usage

Save this example as `example.php` at the application root (the directory containing `vendor/`) and run `php example.php` there. It also works in this checkout after `composer install`.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Dto\DataTransferObject;

require getcwd() . '/vendor/autoload.php';

try {
    final readonly class ExampleUserData extends DataTransferObject
    {
        public function __construct(public string $name, public int $age) {}
    }
    $data = ExampleUserData::fromArray(['name' => 'Ada', 'age' => 36]);
    $updated = $data->with(['age' => 37]);
    echo json_encode($updated, JSON_THROW_ON_ERROR), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Contracts to preserve

The abstract readonly base implements JsonSerializable. fromArray() and with() use named constructor arguments, so keys and types must match the constructor. toArray() includes initialized non-static properties returned by Reflection, including concrete-class private and inherited protected ones; do not store secrets that should not be exported. Conversion is shallow. Properties with the same name can collide in the name-keyed representation. with() constructs a new instance and does not clone state outside the constructor.

## Errors and limitations

Native TypeError/ArgumentCountError/Error can occur for incompatible data; ReflectionException may propagate during export. json_encode() can throw JsonException when JSON_THROW_ON_ERROR is used.

## API reference

The [complete API reference](../../docs/API_REFERENCE.md) lists declared methods, named parameters, defaults, types, public properties, and PHPDoc annotations. See also the [module source](.) and [operational limitations](../../docs/OPERATIONS.md).

## Constructor and inheritance edge cases

`fromArray()` forwards keys directly as named constructor arguments. Unknown keys
raise native `Error` for a non-variadic constructor; missing required parameters
raise `ArgumentCountError`, and incompatible types raise `TypeError`. A variadic
constructor can accept extra names. `with()` follows the same native rules; it
does not silently discard keys or normalize exceptions.

Non-promoted initialized properties are exported too. They work with `with()`
when their names match constructor parameters. A computed property such as
`label`, absent from the constructor, is exported but makes `with()` fail with
an unknown named parameter. Uninitialized properties are omitted; `with()`
reconstructs state rather than cloning it.

Reflection includes private properties declared on the concrete class and
inherited public/protected properties, but omits ancestor-private properties.
A child DTO may therefore expose inherited protected secrets while `with()`
fails if an omitted private value is required by its inherited constructor.
`readonly` prevents reassignment, not disclosure or deep mutation of objects.
Both `jsonSerialize()` and `json_encode($dto)` use the same export.

Do not put secrets in a DTO intended for generic serialization. Public-only
export and a uniform validation exception would change existing contracts and
have not been implemented. Restricting export would also require a separate
decision about how `with()` reconstructs private constructor state.
