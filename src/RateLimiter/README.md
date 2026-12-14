# RateLimiter — File-backed sliding-window attempt budgets

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="RateLimiter: File-backed sliding-window attempt budgets" width="100%">

Apply per-key budgets between cooperating local processes. Store recent timestamps under an exclusive lock before allowing work.

## What does this module provide?

- Atomic local admission decisions.
- Sliding windows and read-only custom checks.

Limit repeated local login/job attempts among cooperating PHP workers. Derive bounded keys from trusted identities rather than arbitrary unbounded input.

## What are the requirements?

PHP 8.4/8.5/8.6. The package requires mbstring even when this module does not call it directly. No external runtime packages. Install `omegaalfa/utils` as described in the [main README](../../README.md).

Private trusted writable storage, native flock and JSON. One SHA-256-named JSON file per key; this is not a distributed service.

Save each example separately as `example.php` at the application root (containing `vendor/`) and run `php example.php` there. Examples use synthetic data and do not target real production directories. They also work in this checkout after `composer install`.

## Quick Start: how do I use RateLimiter?

Admit a local operation

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\RateLimiter\FileRateLimiter;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-rate-' . bin2hex(random_bytes(8));
    $limiter = new FileRateLimiter($directory, maxAttempts: 2, decaySeconds: 60);
    try {
        $key = 'synthetic-account:42';
        $allowed = $limiter->attempt($key, static function (): void { echo 'Allowed.', PHP_EOL; });
        if (!$allowed || $limiter->remaining($key) !== 1) { throw new LogicException('Unexpected budget.'); }
    } finally {
        foreach (glob($directory . '/*.json') ?: [] as $file) { unlink($file); }
        rmdir($directory); // Demo storage only; no other workers use it.
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## How can I observe, consume and reset without check-then-act?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\RateLimiter\FileRateLimiter;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-budget-' . bin2hex(random_bytes(8));
    $limiter = new FileRateLimiter($directory, maxAttempts: 1, decaySeconds: 60);
    try {
        if ($limiter->remaining('new') !== 1 || (glob($directory . '/*') ?: []) !== []) {
            throw new LogicException('An absent-key read created storage.');
        }
        $limiter->attempt('new');
        if ($limiter->attempt('new') || !$limiter->tooManyAttempts('new', 1, 60)) {
            throw new LogicException('Expected a full budget.');
        }
        $limiter->reset('new');
        echo $limiter->remaining('new'), PHP_EOL;
    } finally {
        foreach (glob($directory . '/*.json') ?: [] as $file) { unlink($file); }
        rmdir($directory);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Advanced: Why does a failing callback still consume its allowed hit?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\RateLimiter\FileRateLimiter;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-rate-error-' . bin2hex(random_bytes(8));
    $limiter = new FileRateLimiter($directory, maxAttempts: 1);
    try {
        try {
            $limiter->attempt('job', static function (): void { throw new RuntimeException('Synthetic job failure.'); });
        } catch (RuntimeException $expected) {
            if ($limiter->remaining('job') !== 0) { throw new LogicException('Budget was incorrectly refunded.'); }
        }
        var_export($limiter->attempt('job'));
    } finally {
        foreach (glob($directory . '/*.json') ?: [] as $file) { unlink($file); }
        rmdir($directory);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Which contracts and edge cases matter?

- attempt records an allowed hit before invoking the callback outside the lock. Rejection consumes no hit and skips the callback; callback failure does not refund an allowed hit.
- tooManyAttempts is read-only and does not prune or create storage. remaining/reset do not create absent files, but rewrite existing files under exclusive lock. reset writes [] without unlinking.
- Invalid JSON raises RuntimeException with JsonException as previous. Valid non-array JSON is treated as an empty log; non-numeric entries are ignored. Custom-window reads cannot recover timestamps already pruned by mutations.
- The window uses microtime wall-clock timestamps strictly newer than the cutoff. Clock changes affect results. Files are not garbage-collected automatically, and operations materialize each key log.

```mermaid
sequenceDiagram
    participant W as Worker
    participant F as Key file
    W->>F: LOCK_EX, read and prune
    W->>F: Admit and write timestamps
    W->>F: Unlock and close
    W->>W: Run callback if allowed
    Note over W,F: Callback failure does not refund the hit
```

## Which practices should I follow or avoid?

- Do not implement check-then-attempt as admission control: use attempt for the atomic decision. Keep callbacks idempotent where needed.
- Protect storage against hostile writers and symlink replacement; do not unlink live key files or promise cross-host atomicity.

The exceptions below describe library behavior and the shown calls, not a closed list. TypeError, ValueError, OS/extension failures and user-code exceptions may propagate. Do not suppress I/O or invalid-data failures as success.

## What do the recorded benchmarks establish?

Historical PHP 8.4 shared-key throughput fell from 12752 to 3735 attempts/s between 1 and 4 workers; sharded keys rose from 12897 to 52260 attempts/s. Shared runs also grew the hit list from 200 to 800, so the difference combines contention and log growth. Read-only fixed-hit queries scaled differently.

Historical Phase 4 references: three rounds, five warmups and 30 samples per case; Bookworm Docker, CPUs 0–3, four-CPU quota, 512 MiB, Xdebug/JIT disabled. Medians and p95 aggregated across rounds are not a global percentile. These are not SLAs or new measurements of this checkout. The separate lazy study uses five/ten samples and is incomplete; do not combine its samples with the earlier matrix.

Memory denotes incremental PHP allocation, not RSS. Caches, extensions, wrappers and host services limit generalization. See [methodology](../../benchmarks/README.md) and [results with limitations](../../benchmarks/results/SUMMARY.md).

## What is the complete public API?

Signatures below come from the current code and preserve parameter names. `—` means no declared return (for example, a constructor), or no explicit exception in the failure column; native failures are still possible. PHPDoc refines arrays, callables and resources; it does not provide runtime schema validation. T denotes the target class and TResult the inferred operation result.

<a id="fileratelimiter"></a>
### `Omegaalfa\Utils\RateLimiter\FileRateLimiter`

[Source](FileRateLimiter.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="fileratelimiter-__construct"></a>`__construct(string $directory, int $maxAttempts = 60, int $decaySeconds = 60)` | `—` | Create/resolve storage and require positive maxAttempts/decaySeconds; defaults are 60/60. | InvalidArgumentException; RuntimeException |
| <a id="fileratelimiter-attempt"></a>`attempt(string $key, ?callable $callback = null): bool` | `bool` | Atomically record an allowed attempt, then invoke optional callback outside the lock; rejected attempts return false. PHPDoc types: `$callback: null\|callable(): void`. | InvalidArgumentException; RuntimeException; callback Throwable |
| <a id="fileratelimiter-toomanyattempts"></a>`tooManyAttempts(string $key, int $maxAttempts, int $decaySeconds): bool` | `bool` | Read using custom positive limits without writing, pruning or creating a file. | InvalidArgumentException; RuntimeException |
| <a id="fileratelimiter-remaining"></a>`remaining(string $key): int` | `int` | Return configured remaining budget; absent key creates no file, existing file is pruned/rewritten. | InvalidArgumentException; RuntimeException |
| <a id="fileratelimiter-reset"></a>`reset(string $key): void` | `void` | Validate/read existing log then write []; absent key is a no-op; never unlink the inode. | InvalidArgumentException; RuntimeException |

## How can I compose and verify these contracts?

Related modules: [Lock](../Lock/README.md), [Hasher](../Hasher/README.md).

Contracts exercised by existing tests: [FileRateLimiterTest.php](../../tests/RateLimiter/FileRateLimiterTest.php).

[API index](../../docs/API_REFERENCE.md) · [Operational limitations](../../docs/OPERATIONS.md).
