# EnvLoader — Trusted environment configuration

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="EnvLoader: Trusted environment configuration" width="100%">

Load a small trusted .env file once per process and read scalar configuration with explicit integer, boolean and required-value rules.

## What does this module provide?

- Trusted once-only file loading.
- Explicit missing/empty and typed-access rules.

Bootstrap a local CLI from a private .env, then read typed limits. Prefer deployment-injected configuration in long-running production workers.

## What are the requirements?

PHP 8.4/8.5/8.6. The package requires mbstring even when this module does not call it directly. No external runtime packages. Install `omegaalfa/utils` as described in the [main README](../../README.md).

Enabled getenv/putenv, readable local files and flock. Prefer process-manager or secrets-provider injection in production.

Save each example separately as `example.php` at the application root (containing `vendor/`) and run `php example.php` there. Examples use synthetic data and do not target real production directories. They also work in this checkout after `composer install`.

## Quick Start: how do I use EnvLoader?

Typed injected settings

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\EnvLoader\EnvLoader;

require getcwd() . '/vendor/autoload.php';

try {
    $_ENV['OMEGA_DOC_PORT'] = '05432';
    $_ENV['OMEGA_DOC_DEBUG'] = 'off';
    echo EnvLoader::getInt('OMEGA_DOC_PORT'), PHP_EOL;
    var_export(EnvLoader::getBool('OMEGA_DOC_DEBUG'));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## How can I load a private fixture and observe once-only loading?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\EnvLoader\EnvLoader;

require getcwd() . '/vendor/autoload.php';

try {
    $file = tempnam(sys_get_temp_dir(), 'omega-doc-env-');
    if ($file === false) { throw new RuntimeException('Cannot create fixture.'); }
    try {
        chmod($file, 0600);
        file_put_contents($file, "OMEGA_DOC_RETRIES=03\n");
        EnvLoader::load($file, required: true, overwrite: true, strictPermissions: true);
        $_ENV['OMEGA_DOC_RETRIES'] = '7';
        EnvLoader::load($file, overwrite: true);
        if (EnvLoader::getInt('OMEGA_DOC_RETRIES') !== 7) {
            throw new LogicException('A cached file was unexpectedly reapplied.');
        }
        echo EnvLoader::require('OMEGA_DOC_RETRIES'), PHP_EOL;
    } finally {
        unlink($file);
        unset($_ENV['OMEGA_DOC_RETRIES']);
        putenv('OMEGA_DOC_RETRIES');
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Which contracts and edge cases matter?

- Lookup precedence is $_ENV, getenv, then $_SERVER. A non-scalar higher-priority value is not silently skipped; has returns false and get can throw.
- Empty strings are present to has/get but rejected by require. Zero and whitespace are accepted by require without trimming. Defaults apply only to absence.
- Canonical files are cached after successful processing, including when every variable was skipped. overwrite affects the first load only; it does not reload edits or restore later changes.
- Files are limited to 1 MiB. Supports optional export, BOM, single-line quoted/unquoted values and comments. Double quotes unescape quote/backslash only; no multiline, variable interpolation or general escape evaluation.
- getInt accepts minus and leading zeros, rejects plus/whitespace and values outside PHP integer range. getBool accepts 1/0, true/false, yes/no, on/off case-insensitively, without trimming.

## Which practices should I follow or avoid?

- Enable strictPermissions for .env files: on Unix, no group/other bits; Windows skips this permission check. Parsing is not a sandbox.
- Do not put secrets in exception logs; diagnostics can include keys and file paths. Loading mutates process environment and $_ENV.

The exceptions below describe library behavior and the shown calls, not a closed list. TypeError, ValueError, OS/extension failures and user-code exceptions may propagate. Do not suppress I/O or invalid-data failures as success.

## What do the recorded benchmarks establish?

Historical PHP 8.4 getInt control at the 1 KiB label: median 460 ns and p95 650 ns. This measures repeated scalar access, not parsing, loading files or large environment sets.

Historical Phase 4 references: three rounds, five warmups and 30 samples per case; Bookworm Docker, CPUs 0–3, four-CPU quota, 512 MiB, Xdebug/JIT disabled. Medians and p95 aggregated across rounds are not a global percentile. These are not SLAs or new measurements of this checkout. The separate lazy study uses five/ten samples and is incomplete; do not combine its samples with the earlier matrix.

Memory denotes incremental PHP allocation, not RSS. Caches, extensions, wrappers and host services limit generalization. See [methodology](../../benchmarks/README.md) and [results with limitations](../../benchmarks/results/SUMMARY.md).

## What is the complete public API?

Signatures below come from the current code and preserve parameter names. `—` means no declared return (for example, a constructor), or no explicit exception in the failure column; native failures are still possible. PHPDoc refines arrays, callables and resources; it does not provide runtime schema validation. T denotes the target class and TResult the inferred operation result.

<a id="envloader"></a>
### `Omegaalfa\Utils\EnvLoader\EnvLoader`

[Source](EnvLoader.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="envloader-load"></a>`static load(?string $path = null, bool $required = false, bool $overwrite = false, bool $strictPermissions = false): void` | `void` | Load trusted file or directory/.env, with required/first-load overwrite/Unix permission options; canonical path is cached. | InvalidArgumentException; RuntimeException; native filesystem errors |
| <a id="envloader-has"></a>`static has(string $key): bool` | `bool` | Validate key and report a resolvable scalar, including empty string; not a non-empty check. | InvalidArgumentException |
| <a id="envloader-get"></a>`static get(string $key, ?string $default = null): ?string` | `?string` | Return scalar string preserving empty values; use default only if absent; reject non-scalars. PHPDoc types: `return: string\|null`. | InvalidArgumentException; RuntimeException |
| <a id="envloader-require"></a>`static require(string $key): string` | `string` | Return non-empty scalar string; accept zero and whitespace unchanged. | InvalidArgumentException; RuntimeException |
| <a id="envloader-getint"></a>`static getInt(string $key, ?int $default = null): ?int` | `?int` | Read base-10 signed integer with leading zeros; default only for missing, reject overflow/plus/whitespace. PHPDoc types: `return: int\|null`. | InvalidArgumentException; RuntimeException |
| <a id="envloader-getbool"></a>`static getBool(string $key, ?bool $default = null): ?bool` | `?bool` | Read one of 1/0, true/false, yes/no, on/off without trimming; default only for missing. PHPDoc types: `return: bool\|null`. | InvalidArgumentException; RuntimeException |

## How can I compose and verify these contracts?

Related modules: [Retry](../Retry/README.md), [Process](../Process/README.md).

Contracts exercised by existing tests: [EnvLoaderTest.php](../../tests/EnvLoader/EnvLoaderTest.php).

[API index](../../docs/API_REFERENCE.md) · [Operational limitations](../../docs/OPERATIONS.md).
