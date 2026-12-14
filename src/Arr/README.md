# Arr — Nested array transformations

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Arr: Nested array transformations" width="100%">

Read configuration paths and reshape records without modifying the root input array. Distinguish a missing key from a key containing null.

## What does this module provide?

- Nullable dot-path reads.
- Copy-returning projections and grouping.

Project outbound API fields and group warehouse order lines. Apply business validation before transformation.

## What are the requirements?

PHP 8.4/8.5/8.6. The package requires mbstring even when this module does not call it directly. No external runtime packages. Install `omegaalfa/utils` as described in the [main README](../../README.md).

Native arrays; nested reads may traverse ArrayAccess and initialized public object properties.

Save each example separately as `example.php` at the application root (containing `vendor/`) and run `php example.php` there. Examples use synthetic data and do not target real production directories. They also work in this checkout after `composer install`.

## Quick Start: how do I use Arr?

Nullable configuration

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Arr\Arr;

require getcwd() . '/vendor/autoload.php';

try {
    $config = ['database' => ['host' => 'localhost', 'password' => null]];
    if (!Arr::has($config, 'database.password')) {
        throw new LogicException('The password key must exist.');
    }
    $next = Arr::set($config, 'database.port', 5432);
    var_export(Arr::only($next, ['database.host', 'database.port']));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## How can I group order lines and export a public projection?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Arr\Arr;
use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

try {
    $lines = ['a' => ['sku' => 'BK-1', 'warehouse' => 'east', 'units' => 2],
              'b' => ['sku' => 'BK-2', 'warehouse' => 'west', 'units' => 1]];
    $groups = Arr::groupBy($lines, static fn (array $line, string $key): string => $line['warehouse']);
    $public = array_map(static fn (array $line): array => Arr::only($line, ['sku', 'units']), $lines);
    echo Json::encode(['warehouses' => array_keys($groups), 'lines' => $public]), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Which contracts and edge cases matter?

- Dot paths reject empty strings, NUL and empty segments. A numeric key is one segment. Literal dots in keys cannot be escaped.
- set/forget/only create arrays; this is not a deep clone of nested objects. Scalar intermediate values are replaced by arrays on set.
- pluck preserves input keys. groupBy preserves group encounter order but appends each member with new numeric keys. String callbacks are interpreted as paths; use a Closure.
- ArrayAccess null detection follows offsetExists, which may use isset semantics. dot/undot can collide when original keys contain dots.

## Which practices should I follow or avoid?

- Whitelist outgoing fields with only; do not confuse data selection with validation or authorization.
- Avoid repeatedly copying large arrays in a loop; transform once and measure actual workload memory.

The exceptions below describe library behavior and the shown calls, not a closed list. TypeError, ValueError, OS/extension failures and user-code exceptions may propagate. Do not suppress I/O or invalid-data failures as success.

## What do the recorded benchmarks establish?

Historical PHP 8.4 fixed-path Arr.get control: median 510 ns, p95 630 ns, incremental peak 496 bytes at the 1 KiB label. Input depth was fixed; this does not measure array-size scalability.

Historical Phase 4 references: three rounds, five warmups and 30 samples per case; Bookworm Docker, CPUs 0–3, four-CPU quota, 512 MiB, Xdebug/JIT disabled. Medians and p95 aggregated across rounds are not a global percentile. These are not SLAs or new measurements of this checkout. The separate lazy study uses five/ten samples and is incomplete; do not combine its samples with the earlier matrix.

Memory denotes incremental PHP allocation, not RSS. Caches, extensions, wrappers and host services limit generalization. See [methodology](../../benchmarks/README.md) and [results with limitations](../../benchmarks/results/SUMMARY.md).

## What is the complete public API?

Signatures below come from the current code and preserve parameter names. `—` means no declared return (for example, a constructor), or no explicit exception in the failure column; native failures are still possible. PHPDoc refines arrays, callables and resources; it does not provide runtime schema validation. T denotes the target class and TResult the inferred operation result.

<a id="arr"></a>
### `Omegaalfa\Utils\Arr\Arr`

[Source](Arr.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="arr-get"></a>`static get(array $array, string\|int $key, mixed $default = null): mixed` | `mixed` | Read a dot path; return default only when absent, preserving existing null. PHPDoc types: `$array: array<array-key, mixed>`. | InvalidArgumentException; ArrayAccess errors |
| <a id="arr-has"></a>`static has(array $array, string\|int $key): bool` | `bool` | Report path existence; ArrayAccess presence follows offsetExists. PHPDoc types: `$array: array<array-key, mixed>`. | InvalidArgumentException; ArrayAccess errors |
| <a id="arr-set"></a>`static set(array $array, string\|int $key, mixed $value): array` | `array` | Return a new nested array with value at key; replace scalar intermediates. PHPDoc types: `$array: array<array-key, mixed>; return: array<array-key, mixed>`. | InvalidArgumentException |
| <a id="arr-forget"></a>`static forget(array $array, string\|int ...$keys): array` | `array` | Remove every variadic path; ignore missing paths and preserve other keys. PHPDoc types: `$array: array<array-key, mixed>; return: array<array-key, mixed>`. | InvalidArgumentException |
| <a id="arr-pluck"></a>`static pluck(array $array, string\|int $key, mixed $default = null): array` | `array` | Extract one path per element, preserving outer keys and using default when absent. PHPDoc types: `$array: array<array-key, mixed>; return: array<array-key, mixed>`. | InvalidArgumentException; ArrayAccess errors |
| <a id="arr-groupby"></a>`static groupBy(array $array, callable\|string\|int $by): array` | `array` | Group by path or non-string callable(value, key); group keys must be string or int. PHPDoc types: `$array: array<array-key, mixed>; $by: string\|int\|callable(mixed, array-key): mixed; return: array<string\|int, array<array-key, mixed>>`. | InvalidArgumentException; callback Throwable |
| <a id="arr-only"></a>`static only(array $array, array $keys): array` | `array` | Select existing paths into a new nested array; keys is a list of paths. PHPDoc types: `$array: array<array-key, mixed>; $keys: list<string\|int>; return: array<array-key, mixed>`. | InvalidArgumentException; ArrayAccess errors |
| <a id="arr-dot"></a>`static dot(array $array): array` | `array` | Flatten non-empty nested arrays; retain empty arrays as leaves; collisions are possible. PHPDoc types: `$array: array<array-key, mixed>; return: array<string, mixed>`. | — |
| <a id="arr-undot"></a>`static undot(array $array): array` | `array` | Expand dot paths into nested arrays; conflicting paths follow iteration order. PHPDoc types: `$array: array<array-key, mixed>; return: array<array-key, mixed>`. | InvalidArgumentException |
| <a id="arr-first"></a>`static first(array $array, ?callable $callback = null, mixed $default = null): mixed` | `mixed` | Return first value satisfying callback(value, key), or default; null can match. PHPDoc types: `$array: array<array-key, mixed>; $callback: null\|callable(mixed, array-key): bool`. | callback Throwable |
| <a id="arr-last"></a>`static last(array $array, ?callable $callback = null, mixed $default = null): mixed` | `mixed` | Return last matching value or default; with no callback use last key directly. PHPDoc types: `$array: array<array-key, mixed>; $callback: null\|callable(mixed, array-key): bool`. | callback Throwable |

## How can I compose and verify these contracts?

Related modules: [Json](../Json/README.md), [EnvLoader](../EnvLoader/README.md).

Contracts exercised by existing tests: [ArrTest.php](../../tests/Arr/ArrTest.php).

[API index](../../docs/API_REFERENCE.md) · [Operational limitations](../../docs/OPERATIONS.md).
