# Helpers — Explicit opt-in global functions

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Helpers: Explicit opt-in global functions" width="100%">

Add small legacy-friendly global text, validation, JSON and debugging functions only when the application explicitly includes them.

## What does this module provide?

- Explicit opt-in compatibility entry points.
- Typed validation without silent sanitization.

Support a legacy application that already calls global validation/text functions while new reusable code adopts namespaced classes.

## What are the requirements?

PHP 8.4/8.5/8.6. The package requires mbstring even when this module does not call it directly. No external runtime packages. Install `omegaalfa/utils` as described in the [main README](../../README.md).

Composer autoload must be loaded first. helpers/functions.php and helpers/debug.php are separate opt-in entry points; mbstring follows the package requirement.

Save each example separately as `example.php` at the application root (containing `vendor/`) and run `php example.php` there. Examples use synthetic data and do not target real production directories. They also work in this checkout after `composer install`.

## Quick Start: how do I use Helpers?

Load text and validation helpers explicitly

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Str\Str;

require getcwd() . '/vendor/autoload.php';

try {
    $source = (new ReflectionClass(Str::class))->getFileName();
    if (!is_string($source)) { throw new RuntimeException('Cannot locate the installed package.'); }
    require_once dirname($source, 3) . '/helpers/functions.php';
    echo slugify('Relatório de São Paulo'), PHP_EOL;
    $limit = filter_validate_int('25');
    if ($limit === null) { throw new InvalidArgumentException('Invalid limit.'); }
    echo $limit, PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## How can I reject scalar JSON roots and opt into debug separately?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

try {
    $source = (new ReflectionClass(Json::class))->getFileName();
    if (!is_string($source)) { throw new RuntimeException('Cannot locate the installed package.'); }
    require_once dirname($source, 3) . '/helpers/functions.php';
    require_once dirname($source, 3) . '/helpers/debug.php';
    try {
        jsonToArray('42', throw: true);
        throw new LogicException('Scalar root was unexpectedly accepted.');
    } catch (UnexpectedValueException $expected) {
        dump_debug(['rejected' => 'scalar JSON root']);
    }
    echo arrayToJson(['order' => 'ORD-42'], throw: true), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Which contracts and edge cases matter?

- Definitions are guarded with function_exists. If another package already defines a name, its implementation wins; inclusion cannot guarantee these contracts in a polluted global namespace.
- filter_validate_* validators return typed values or null; they do not sanitize invalid input. Email validation trims first. Integer validation follows FILTER_VALIDATE_INT, unlike EnvLoader leading-zero normalization.
- filter_validate_sql checks one simple ASCII identifier only. It does not escape SQL, allow qualified identifiers, bind values or authorize table access.
- arrayToJson/jsonToArray return null on supported JSON errors by default; throw:true exposes exceptions. jsonToArray accepts only array/object roots, rejecting scalars even when valid JSON.
- timestamp uses the requested timezone without changing the global timezone. LatinText is an internal class: limited Latin mapping, with unmapped characters left unchanged; prefer Str for public text APIs.

## Which practices should I follow or avoid?

- Prefer namespaced classes in reusable libraries. Opt into globals at one application bootstrap point and check collisions.
- Use prepared statements for SQL values and an application allowlist for identifiers; validation is not an SQL-injection defense by itself.

The exceptions below describe library behavior and the shown calls, not a closed list. TypeError, ValueError, OS/extension failures and user-code exceptions may propagate. Do not suppress I/O or invalid-data failures as success.

## What is the complete public API?

Signatures below come from the current code and preserve parameter names. `—` means no declared return (for example, a constructor), or no explicit exception in the failure column; native failures are still possible. PHPDoc refines arrays, callables and resources; it does not provide runtime schema validation. T denotes the target class and TResult the inferred operation result.

<a id="latintext"></a>
### `Omegaalfa\Utils\Helpers\LatinText`

[Source](LatinText.php).

Internal class; its public method is inventoried but is not a stable extension API.

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="latintext-transliterate"></a>`static transliterate(string $value): string` | `string` | Internal API: map supported Latin bytes with strtr; leave other characters untouched; no stable public extension contract. | — |

### Opt-in global functions

| Function and parameters | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="function-removeracentos"></a>`removerAcentos(string $string): string` | `string` | Transliterate supported Latin text and remove symbols outside ASCII letters, digits and spaces. | — |
| <a id="function-slugify"></a>`slugify(string $string): string` | `string` | Delegate to Str::slugify using its default divider. | InvalidArgumentException; RuntimeException |
| <a id="function-normalizarespacos"></a>`normalizarEspacos(string $string): string` | `string` | Trim and collapse Unicode whitespace; invalid UTF-8 regex failure falls back to trimmed input. | — |
| <a id="function-filter_validate_int"></a>`filter_validate_int(string\|int $value): ?int` | `?int` | Use native FILTER_VALIDATE_INT without sanitizing; return int or null; leading-zero strings follow native rules. | — |
| <a id="function-filter_validate_float"></a>`filter_validate_float(string\|int\|float $value): ?float` | `?float` | Use native FILTER_VALIDATE_FLOAT; return float or null rather than modified invalid input. | — |
| <a id="function-filter_validate_email"></a>`filter_validate_email(string $email): ?string` | `?string` | Trim the address then validate using FILTER_VALIDATE_EMAIL; return validated string or null. | — |
| <a id="function-filter_validate_sql"></a>`filter_validate_sql(string $identifier): ?string` | `?string` | Accept one ASCII identifier beginning with letter/underscore; return unchanged or null; not SQL escaping. | — |
| <a id="function-timestamp"></a>`timestamp(string $timezone = 'America/Sao_Paulo'): string` | `string` | Format current wall time as Y-m-d H:i:s in the supplied timezone without changing global timezone. | DateInvalidTimeZoneException |
| <a id="function-arraytojson"></a>`arrayToJson(array $array, bool $throw = false): ?string` | `?string` | Encode array using Json; return null on JsonException unless throw=true, which rethrows it. | JsonException when throw=true; serialization callback errors |
| <a id="function-jsontoarray"></a>`jsonToArray(string $json, bool $throw = false): ?array` | `?array` | Decode object/array roots only; default null on malformed/scalar input, or expose errors with throw=true. | JsonException; UnexpectedValueException when throw=true |
| <a id="function-dump_debug"></a>`dump_debug(mixed ...$values): void` | `void` | Opt-in non-terminating global alias of Debug::dump. | var_dump / __debugInfo errors |
| <a id="function-ss"></a>`ss(mixed ...$values): void` | `void` | Opt-in global alias of Debug::ss. | var_dump / __debugInfo errors |
| <a id="function-dd"></a>`dd(mixed ...$values): never` | `never` | Opt-in global alias of Debug::dd; terminates with exit status 1. | var_dump / __debugInfo errors; exit(1) |

## How can I compose and verify these contracts?

Related modules: [Str](../Str/README.md), [Json](../Json/README.md), [Debug](../Debug/README.md).

Contracts exercised by existing tests: [FunctionsTest.php](../../tests/Helpers/FunctionsTest.php).

[API index](../../docs/API_REFERENCE.md) · [Operational limitations](../../docs/OPERATIONS.md).
