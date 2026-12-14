# Lock — Local advisory mutual exclusion

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Lock: Local advisory mutual exclusion" width="100%">

Coordinate cooperating local workers using named flock locks, with non-blocking acquisition by default.

## What does this module provide?

- Named advisory exclusion.
- Non-blocking acquisition and explicit release.

Prevent overlapping maintenance jobs on one shared local storage domain. Use a distinct bounded name for each exclusion scope.

## What are the requirements?

PHP 8.4/8.5/8.6. The package requires mbstring even when this module does not call it directly. No external runtime packages. Install `omegaalfa/utils` as described in the [main README](../../README.md).

Local writable directory and native flock. Storage must preserve shared inode/locking semantics for every worker.

Save each example separately as `example.php` at the application root (containing `vendor/`) and run `php example.php` there. Examples use synthetic data and do not target real production directories. They also work in this checkout after `composer install`.

## Quick Start: how do I use Lock?

Non-blocking maintenance job

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Lock\LockFactory;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-lock-' . bin2hex(random_bytes(8));
    $factory = new LockFactory($directory);
    $lock = $factory->create('orders:rebuild');
    try {
        if (!$lock->acquire()) { throw new RuntimeException('Another worker owns this job.'); }
        echo 'Exclusive maintenance section.', PHP_EOL;
    } finally {
        $lock->release();
        foreach (glob($directory . '/*.lock') ?: [] as $file) { unlink($file); }
        rmdir($directory); // Demo only; never remove active production lock files.
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## How can I observe contention using two independent lock objects?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Lock\LockFactory;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-contend-' . bin2hex(random_bytes(8));
    $factory = new LockFactory($directory);
    $first = $factory->create('invoice-export');
    $second = $factory->create('invoice-export');
    try {
        if (!$first->acquire() || $second->acquire()) { throw new LogicException('Expected contention.'); }
        $first->release();
        if (!$second->acquire()) { throw new LogicException('Lock was not released.'); }
        echo 'Second owner acquired the lock.', PHP_EOL;
    } finally {
        $first->release(); $second->release();
        foreach (glob($directory . '/*.lock') ?: [] as $file) { unlink($file); }
        rmdir($directory);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Which contracts and edge cases matter?

- LockFactory creates private directories when needed, rejects a final symlink directory, canonicalizes the path and hashes names with SHA-256. Names need only be non-empty.
- acquire(false) returns false on contention; acquire(true) waits without a timeout. Re-acquiring an already held FileLock returns true, without a recursion counter.
- release is idempotent and closes the handle. Destructor attempts release without propagating exceptions. Lock files intentionally remain on disk; unlinking/replacing them during use can break exclusion.

## Which practices should I follow or avoid?

- Always release in finally; do not depend on destructor timing. The lock is advisory and only coordinates workers that acquire it.
- Avoid untrusted shared directories and do not assume network filesystems provide distributed locks.

The exceptions below describe library behavior and the shown calls, not a closed list. TypeError, ValueError, OS/extension failures and user-code exceptions may propagate. Do not suppress I/O or invalid-data failures as success.

## What is the complete public API?

Signatures below come from the current code and preserve parameter names. `—` means no declared return (for example, a constructor), or no explicit exception in the failure column; native failures are still possible. PHPDoc refines arrays, callables and resources; it does not provide runtime schema validation. T denotes the target class and TResult the inferred operation result.

<a id="filelock"></a>
### `Omegaalfa\Utils\Lock\FileLock`

[Source](FileLock.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="filelock-__construct"></a>`__construct(string $name, string $path)` | `—` | Store diagnostic name and file path; construction does not acquire or validate a factory directory. | — |
| <a id="filelock-__destruct"></a>`__destruct()` | `—` | Attempt release and suppress thrown failures during shutdown. | — |
| <a id="filelock-acquire"></a>`acquire(bool $blocking = false): bool` | `bool` | Acquire exclusive flock; false on non-blocking contention, true if this object already owns it. | RuntimeException |
| <a id="filelock-release"></a>`release(): void` | `void` | Unlock and close; no-op when not acquired; file remains on disk. | RuntimeException |
| <a id="filelock-isacquired"></a>`isAcquired(): bool` | `bool` | Report whether this object holds a resource, not whether any other process owns the name. | — |

<a id="lockfactory"></a>
### `Omegaalfa\Utils\Lock\LockFactory`

[Source](LockFactory.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="lockfactory-__construct"></a>`__construct(?string $directory = null)` | `—` | Resolve/create a writable non-symlink directory; default is temporary omegaalfa-locks. | InvalidArgumentException; RuntimeException; native ValueError |
| <a id="lockfactory-create"></a>`create(string $name): Omegaalfa\Utils\Lock\LockInterface` | `Omegaalfa\Utils\Lock\LockInterface` | Hash a non-empty name to a lock path and return a new unacquired LockInterface. PHPDoc types: `return: LockInterface`. | InvalidArgumentException |
| <a id="lockfactory-getdirectory"></a>`getDirectory(): string` | `string` | Return canonical absolute storage directory. | — |

<a id="lockinterface"></a>
### `Omegaalfa\Utils\Lock\LockInterface`

[Source](LockInterface.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="lockinterface-acquire"></a>`acquire(bool $blocking = false): bool` | `bool` | Acquire exclusive flock; false on non-blocking contention, true if this object already owns it. | RuntimeException |
| <a id="lockinterface-release"></a>`release(): void` | `void` | Unlock and close; no-op when not acquired; file remains on disk. | RuntimeException |
| <a id="lockinterface-isacquired"></a>`isAcquired(): bool` | `bool` | Report whether this object holds a resource, not whether any other process owns the name. | — |

## How can I compose and verify these contracts?

Related modules: [Filesystem](../Filesystem/README.md), [RateLimiter](../RateLimiter/README.md).

Contracts exercised by existing tests: [LockTest.php](../../tests/Lock/LockTest.php).

[API index](../../docs/API_REFERENCE.md) · [Operational limitations](../../docs/OPERATIONS.md).
