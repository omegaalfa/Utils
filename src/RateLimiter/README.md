# File-backed sliding-window rate limiting

[English](README.md) | [Português (Brasil)](../../docs/pt-BR/modules/RateLimiter.md)

This `omegaalfa/utils` component supports PHP 8.4, 8.5, and 8.6 and has no external runtime packages. See the [main README](../../README.md) for installation and extension requirements.

## Usage

Save this example as `example.php` at the application root (the directory containing `vendor/`) and run `php example.php` there. It also works in this checkout after `composer install`.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\RateLimiter\FileRateLimiter;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/utils-rate-' . bin2hex(random_bytes(8));
    $limiter = new FileRateLimiter($directory, maxAttempts: 2, decaySeconds: 60);
    try {
        var_export($limiter->attempt('example'));
        var_export($limiter->tooManyAttempts('example', 2, 60));
        echo ' Disponíveis: ', $limiter->remaining('example'), PHP_EOL;
    } finally {
        unlink($directory . '/' . hash('sha256', 'example') . '.json');
        rmdir($directory);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Contracts to preserve

State is stored in one SHA-256-named JSON file per key with microtime(true) timestamps. attempt() prunes, consumes when allowed, and writes under LOCK_EX; rejection does not consume. The callback runs after lock release, so callback failure does not undo consumption and is not serialized. tooManyAttempts() requires explicit limits and uses LOCK_SH for an existing file; it does not create, prune, or rewrite state. For an absent key, remaining() returns the full budget and reset() is a no-op; neither creates a file. For existing files, remaining() still prunes/writes under an exclusive lock and reset() validates JSON then writes an empty list without unlinking or replacing the inode. Keep windows consistent for a key: attempt() prunes using the instance window.

## Errors and limitations

InvalidArgumentException is thrown for invalid keys/limits/directories; RuntimeException for I/O/JSON failures. Protect the directory from symlinks and hostile writers. Cooperative locks depend on the filesystem. This is not distributed or crash-safe storage; there is no fsync, file TTL, or automatic key cleanup. Wall-clock changes affect windows. A query does not reserve capacity: call attempt().

## API reference

The [complete API reference](../../docs/API_REFERENCE.md) lists declared methods, named parameters, defaults, types, public properties, and PHPDoc annotations. See also the [module source](.) and [operational limitations](../../docs/OPERATIONS.md).

## How does contention affect capacity?

In the [reproducible results](../../benchmarks/results/SUMMARY.md), four workers
using separate keys reached about 51–53 thousand attempts/s, compared with
3.7–3.8 thousand/s on one key. The shared scenario also grew history from 200
to 800 hits, combining volume and contention. Queries on a fixed key with 256
hits scaled from about 15–16 thousand to 60 thousand queries/s. These are local
tmpfs measurements, not production capacity guarantees. State grows with keys
and hits; files are not collected automatically.

Absent-key checks observe the current absence; they do not reserve quota or
prevent a later concurrent attempt from creating state. Existing state operations
keep their read-modify-write cycle under LOCK_EX. Malformed JSON raises
RuntimeException without clearing the file. Do not remove or replace live state
files externally; filesystem failures still propagate.
