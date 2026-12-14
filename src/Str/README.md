# Str — Explicit string operations

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Str: Explicit string operations" width="100%">

Build slugs, truncate UTF-8 text and mask known ranges. Choose byte or character semantics deliberately.

## What does this module provide?

- Explicit byte/UTF-8 operations.
- Slugs and random hexadecimal strings.

Produce catalog labels, previews and redacted operator displays. Keep canonical identifiers separate from human-readable slugs.

## What are the requirements?

PHP 8.4/8.5/8.6. The package requires mbstring even when this module does not call it directly. No external runtime packages. Install `omegaalfa/utils` as described in the [main README](../../README.md).

mbstring for truncate/maskUtf8; native random_bytes for random. Internal LatinText supplies limited transliteration without intl.

Save each example separately as `example.php` at the application root (containing `vendor/`) and run `php example.php` there. Examples use synthetic data and do not target real production directories. They also work in this checkout after `composer install`.

## Quick Start: how do I use Str?

Display-safe text lengths

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Str\Str;

require getcwd() . '/vendor/autoload.php';

try {
    echo Str::slugify('Relatório de São Paulo'), PHP_EOL;
    echo Str::truncate('Pedido recebido em São Paulo', 15), PHP_EOL;
    echo Str::maskUtf8('João da Silva', '*', 2, 5), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## How can I build a searchable label without treating it as identity?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Str\Str;
use Omegaalfa\Utils\Identifier\Uuid;

require getcwd() . '/vendor/autoload.php';

try {
    $title = 'Café especial — lote 42';
    $record = ['id' => Uuid::v7(), 'slug' => Str::slugify($title),
               'preview' => Str::truncate($title, 12, '…')];
    $token = Str::random(32);
    if (strlen($token) !== 32 || !ctype_xdigit($token)) {
        throw new LogicException('Unexpected token format.');
    }
    var_export($record);
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Which contracts and edge cases matter?

- contains/startsWith/endsWith use native case-sensitive byte comparisons; an empty needle matches.
- slugify maps supported Latin characters, replaces non-ASCII alphanumeric runs and trims the divider. Divider must be one non-alphanumeric byte; this is not general Unicode normalization.
- truncate counts UTF-8 code points and appends a suffix outside the requested length. mask is byte-oriented; maskUtf8 counts code points, not grapheme clusters.
- random returns exactly the requested count of hexadecimal characters; odd lengths truncate one nibble. Zero returns an empty string.

## Which practices should I follow or avoid?

- Use maskUtf8 for valid UTF-8; masking is presentation, not encryption or removal of the original secret.
- Do not use a slug as a unique identifier; different strings can produce the same output.

The exceptions below describe library behavior and the shown calls, not a closed list. TypeError, ValueError, OS/extension failures and user-code exceptions may propagate. Do not suppress I/O or invalid-data failures as success.

## What do the recorded benchmarks establish?

Historical PHP 8.4 contains on a 1 MiB string: median 8840 ns versus native str_contains 8830 ns. The tiny difference is not evidence of a speedup; both use native byte matching.

Historical Phase 4 references: three rounds, five warmups and 30 samples per case; Bookworm Docker, CPUs 0–3, four-CPU quota, 512 MiB, Xdebug/JIT disabled. Medians and p95 aggregated across rounds are not a global percentile. These are not SLAs or new measurements of this checkout. The separate lazy study uses five/ten samples and is incomplete; do not combine its samples with the earlier matrix.

Memory denotes incremental PHP allocation, not RSS. Caches, extensions, wrappers and host services limit generalization. See [methodology](../../benchmarks/README.md) and [results with limitations](../../benchmarks/results/SUMMARY.md).

## What is the complete public API?

Signatures below come from the current code and preserve parameter names. `—` means no declared return (for example, a constructor), or no explicit exception in the failure column; native failures are still possible. PHPDoc refines arrays, callables and resources; it does not provide runtime schema validation. T denotes the target class and TResult the inferred operation result.

<a id="str"></a>
### `Omegaalfa\Utils\Str\Str`

[Source](Str.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="str-contains"></a>`static contains(string $haystack, string $needle): bool` | `bool` | Case-sensitive native substring test; empty needle is true. | — |
| <a id="str-startswith"></a>`static startsWith(string $haystack, string $needle): bool` | `bool` | Native prefix test; empty prefix is true. | — |
| <a id="str-endswith"></a>`static endsWith(string $haystack, string $needle): bool` | `bool` | Native suffix test; empty suffix is true. | — |
| <a id="str-slugify"></a>`static slugify(string $text, string $divider = '-'): string` | `string` | Transliterate supported Latin characters and join ASCII alphanumeric runs with divider. | InvalidArgumentException; RuntimeException |
| <a id="str-truncate"></a>`static truncate(string $text, int $length, string $append = '...'): string` | `string` | Keep at most length UTF-8 code points, then append suffix only if truncated; length cannot be negative. | InvalidArgumentException |
| <a id="str-random"></a>`static random(int $length = 16): string` | `string` | Generate length hexadecimal characters; zero is empty and negative is invalid. | InvalidArgumentException; Random\RandomException |
| <a id="str-mask"></a>`static mask(string $string, string $character, int $index, ?int $length = null): string` | `string` | Replace a byte range; character is exactly one byte, negative index counts from end, null length masks remaining bytes. | InvalidArgumentException |
| <a id="str-maskutf8"></a>`static maskUtf8(string $string, string $character, int $index, ?int $length = null): string` | `string` | Replace a code-point range; require valid UTF-8 input and a one-code-point mask; non-negative optional length. | InvalidArgumentException |

## How can I compose and verify these contracts?

Related modules: [Identifier](../Identifier/README.md), [Helpers](../Helpers/README.md).

Contracts exercised by existing tests: [StrTest.php](../../tests/StrTest.php).

[API index](../../docs/API_REFERENCE.md) · [Operational limitations](../../docs/OPERATIONS.md).
