# Json — JSON with explicit failure semantics

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Json: JSON with explicit failure semantics" width="100%">

Encode and decode service payloads without silently accepting malformed JSON. Validate syntax without constructing a decoded PHP value.

## What does this module provide?

- Exception-based encode/decode.
- Syntax-only validation.

Decode webhook bodies and write bounded configuration payloads. Validate the decoded domain shape separately.

## What are the requirements?

PHP 8.4/8.5/8.6. The package requires mbstring even when this module does not call it directly. No external runtime packages. Install `omegaalfa/utils` as described in the [main README](../../README.md).

Native JSON functions, including json_validate; no serializer framework or schema validator.

Save each example separately as `example.php` at the application root (containing `vendor/`) and run `php example.php` there. Examples use synthetic data and do not target real production directories. They also work in this checkout after `composer install`.

## Quick Start: how do I use Json?

Check a decoded object shape

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

try {
    $payload = Json::decode('{"order":"ORD-42","units":2}');
    if (!is_array($payload) || !is_string($payload['order'] ?? null) || !is_int($payload['units'] ?? null)) {
        throw new UnexpectedValueException('Invalid order shape.');
    }
    echo Json::encode($payload, JSON_UNESCAPED_UNICODE), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## How can I handle native partial JSON explicitly?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

try {
    $values = ['known' => 'ok', 'nonFinite' => INF];
    try {
        Json::encode($values);
        throw new LogicException('Non-finite float unexpectedly encoded.');
    } catch (JsonException $expected) {
        echo 'Strict encoding rejected the value.', PHP_EOL;
    }
    $partial = Json::encode($values, JSON_PARTIAL_OUTPUT_ON_ERROR);
    if ($partial !== '{"known":"ok","nonFinite":0}') {
        throw new LogicException('Unexpected native partial-output contract.');
    }
    echo $partial, PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Which contracts and edge cases matter?

- encode always adds JSON_THROW_ON_ERROR, with depth 512. Native JSON_PARTIAL_OUTPUT_ON_ERROR takes precedence and can return partial output instead of throwing.
- decode defaults to associative arrays for objects; false returns stdClass objects. Valid JSON null and scalar roots are accepted.
- isValid checks syntax only. It does not establish required fields, types, authorization, UTF-8 business rules or semantic correctness.

## Which practices should I follow or avoid?

- Decode once when the value is needed; avoid validating then decoding the same document.
- Use partial output only when its substitutions are acceptable; never silently persist it as complete financial or security data.

The exceptions below describe library behavior and the shown calls, not a closed list. TypeError, ValueError, OS/extension failures and user-code exceptions may propagate. Do not suppress I/O or invalid-data failures as success.

## What do the recorded benchmarks establish?

Historical PHP 8.4 decode of 1 MiB: median 708397 ns, p95 882532 ns, incremental peak 1053080 bytes; native decode with equivalent flags/depth/associative mode had median 708554 ns. No general speed advantage is established.

Historical Phase 4 references: three rounds, five warmups and 30 samples per case; Bookworm Docker, CPUs 0–3, four-CPU quota, 512 MiB, Xdebug/JIT disabled. Medians and p95 aggregated across rounds are not a global percentile. These are not SLAs or new measurements of this checkout. The separate lazy study uses five/ten samples and is incomplete; do not combine its samples with the earlier matrix.

Memory denotes incremental PHP allocation, not RSS. Caches, extensions, wrappers and host services limit generalization. See [methodology](../../benchmarks/README.md) and [results with limitations](../../benchmarks/results/SUMMARY.md).

## What is the complete public API?

Signatures below come from the current code and preserve parameter names. `—` means no declared return (for example, a constructor), or no explicit exception in the failure column; native failures are still possible. PHPDoc refines arrays, callables and resources; it does not provide runtime schema validation. T denotes the target class and TResult the inferred operation result.

<a id="json"></a>
### `Omegaalfa\Utils\Json\Json`

[Source](Json.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="json-encode"></a>`static encode(mixed $value, int $flags = 0): string` | `string` | Encode at depth 512 with flags plus JSON_THROW_ON_ERROR; partial-output flag can override throwing. | JsonException; JsonSerializable callback errors |
| <a id="json-decode"></a>`static decode(string $json, bool $associative = true): mixed` | `mixed` | Decode depth 512; associative=true yields arrays for objects, false yields stdClass; scalar roots are valid. | JsonException |
| <a id="json-isvalid"></a>`static isValid(string $json): bool` | `bool` | Validate JSON syntax at depth 512 without building a decoded value. | — |

## How can I compose and verify these contracts?

Related modules: [Arr](../Arr/README.md), [Stream](../Stream/README.md), [Dto](../Dto/README.md).

Contracts exercised by existing tests: [JsonTest.php](../../tests/Json/JsonTest.php).

[API index](../../docs/API_REFERENCE.md) · [Operational limitations](../../docs/OPERATIONS.md).
