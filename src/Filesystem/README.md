# Filesystem — Root-scoped file operations and traversal

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Filesystem: Root-scoped file operations and traversal" width="100%">

Operate on files beneath a canonical root and choose sorted materialized listings or incremental SPL traversal. Use explicit overwrite and permission rules.

## What does this module provide?

- Explicit overwrite and recovery boundaries.
- Shared sorted and lazy traversal with root checks.

Publish small JSON artifacts, ingest CSV files and scan export directories. Use unsorted lazy traversal when the first available match is sufficient.

## What are the requirements?

PHP 8.4/8.5/8.6. The package requires mbstring even when this module does not call it directly. No external runtime packages. Install `omegaalfa/utils` as described in the [main README](../../README.md).

Native filesystem, SPL and Stream; trusted root writers and OS permissions remain essential. Construction may create the root with mode 0755 (subject to umask).

Save each example separately as `example.php` at the application root (containing `vendor/`) and run `php example.php` there. Examples use synthetic data and do not target real production directories. They also work in this checkout after `composer install`.

## Quick Start: how do I use Filesystem?

Store a private JSON document

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Filesystem\Filesystem;
use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-fs-' . bin2hex(random_bytes(8));
    $fs = new Filesystem($directory);
    try {
        $fs->write('orders/42.json', Json::encode(['id' => 'ORD-42']), permissions: 0600);
        echo $fs->read('orders/42.json'), PHP_EOL;
    } finally {
        $fs->deleteRecursive('.', force: true); // Only this newly created demo root.
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## How can I filter incrementally and release a retained generator?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Filesystem\Filesystem;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-walk-' . bin2hex(random_bytes(8));
    $fs = new Filesystem($directory);
    try {
        $fs->write('reports/a.csv', "id,total\n42,10\n");
        $fs->write('reports/b.txt', 'not CSV');
        $paths = $fs->findIterator('*.csv', [static fn (SplFileInfo $file): bool => $file->getSize() > 0]);
        try {
            foreach ($paths as $path) {
                $stream = $fs->stream($path);
                try {
                    foreach ($stream->csvRows() as $row) { var_export($row); }
                } finally { $stream->close(); }
                break;
            }
        } finally { unset($paths); }
    } finally { $fs->deleteRecursive('.', force: true); }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Advanced: How can I overwrite with explicit recovery boundaries?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Filesystem\Filesystem;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-move-' . bin2hex(random_bytes(8));
    $fs = new Filesystem($directory);
    try {
        $fs->write('staging/order.json', '{"id":"ORD-42"}', permissions: 0600);
        $fs->write('published/order.json', '{"id":"old"}', permissions: 0600);
        $fs->copy('published/order.json', 'backup/order.json');
        $fs->move('staging/order.json', 'published/order.json', overwrite: true);
        if ($fs->exists('staging/order.json') || $fs->permissions('published/order.json') !== 0600) {
            throw new LogicException('Unexpected move result.');
        }
        echo $fs->read('published/order.json'), PHP_EOL;
    } finally { $fs->deleteRecursive('.', force: true); }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Which contracts and edge cases matter?

- Operations take root-relative paths; absolute paths, parent segments and NUL are rejected. Parent resolution is confined; exists/delete can inspect/unlink final broken or external symlinks without following targets.
- write replaces existing content; atomic mode uses a same-directory temporary file and rename, not fsync durability. copy is not atomic and applies source permission bits after copying; partial destinations and a permission window can remain on failure.
- move tries rename; overwrite fallback backs up the destination and attempts rollback. Backup cleanup can fail after a completed move; failed rollback can leave .omega-move-* for manual recovery. Cross-filesystem rename is not replaced with copy/delete.
- files/find return sequential sorted forward-slash relative paths. iterate/findIterator return sequential unsorted discovery paths, with validation deferred until first advance. find variants recurse from root; patterns match basenames with * and ? only.
- Filters run in supplied order before yield, after confinement, file-type and basename checks. Truthiness controls acceptance; rejection skips later filters. Callback and native iterator exceptions propagate.
- Traversal includes hidden files, skips unresolved/external file links and never descends directory symlinks. It is a live view, not a snapshot or capability; concurrent changes and TOCTOU remain possible.
- A break does not release a generator that remains referenced. Exhaust, propagate an internal exception or release its last reference; use try/finally around consumer work. deleteRecursive with force can remove the configured root itself.

```mermaid
flowchart LR
    A[Get Generator] --> B[Advance: validate and open]
    B --> C[Filter then yield]
    C --> D[Consumer breaks]
    D --> E[Last reference released in finally]
    E --> F[Iterators released]
```

## Which practices should I follow or avoid?

- Use private roots and permissions:0600 for sensitive files; keep hostile writers outside roots. Confinement is not a chroot or an atomic authorization boundary.
- Do not collect a lazy generator into an array when bounded result memory is the goal. Choose files/find when global sorting is required.

The exceptions below describe library behavior and the shown calls, not a closed list. TypeError, ValueError, OS/extension failures and user-code exceptions may propagate. Do not suppress I/O or invalid-data failures as success.

## What do the recorded benchmarks establish?

The stopped lazy-traversal study has 1134/3024 complete cases; its full matrix is not approved. In PHP 8.4 with 1M flat files and 100% matches, files used median peak 98725896 bytes versus iterate 29056 bytes (99.9706% reduction, 3397.78× ratio). First-result medians were 13682.173 ms versus 0.523 ms. Full-traversal medians 14394.437/14061.814 ms have overlapping sample ranges; no full-scan speedup is established. Discovery order differs from sorted order.

Historical Phase 4 references: three rounds, five warmups and 30 samples per case; Bookworm Docker, CPUs 0–3, four-CPU quota, 512 MiB, Xdebug/JIT disabled. Medians and p95 aggregated across rounds are not a global percentile. These are not SLAs or new measurements of this checkout. The separate lazy study uses five/ten samples and is incomplete; do not combine its samples with the earlier matrix.

Memory denotes incremental PHP allocation, not RSS. Caches, extensions, wrappers and host services limit generalization. See [methodology](../../benchmarks/README.md) and [results with limitations](../../benchmarks/results/SUMMARY.md).

## What is the complete public API?

Signatures below come from the current code and preserve parameter names. `—` means no declared return (for example, a constructor), or no explicit exception in the failure column; native failures are still possible. PHPDoc refines arrays, callables and resources; it does not provide runtime schema validation. T denotes the target class and TResult the inferred operation result.

<a id="filesystem"></a>
### `Omegaalfa\Utils\Filesystem\Filesystem`

[Source](Filesystem.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="filesystem-__construct"></a>`__construct(?string $root = null)` | `—` | Resolve root or cwd and create missing directories; canonical root is retained. | RuntimeException; native filesystem ValueError |
| <a id="filesystem-getroot"></a>`getRoot(): string` | `string` | Return absolute canonical root, not a root-relative path. | — |
| <a id="filesystem-exists"></a>`exists(string $path): bool` | `bool` | Check a confined entry; final broken/external symlinks count as existing without following them. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-read"></a>`read(string $path): string` | `string` | Read an existing readable in-root regular file into a complete string. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-write"></a>`write(string $path, string $contents, int $permissions = 0644, bool $atomic = true): void` | `void` | Replace contents, applying permission bits 0000–0777; atomic=true uses temporary file plus rename. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-createdirectory"></a>`createDirectory(string $path, int $permissions = 0755, bool $recursive = true): void` | `void` | Create with supplied permissions and recursion; validate existing directory confinement. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-copy"></a>`copy(string $source, string $destination, bool $overwrite = false): void` | `void` | Copy an in-root file, requiring overwrite for an existing destination; apply source permission bits afterward. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-move"></a>`move(string $source, string $destination, bool $overwrite = false): void` | `void` | Rename in-root source; overwrite supports files and may use destination backup/rollback; no cross-filesystem copy fallback. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-delete"></a>`delete(string $path): void` | `void` | Unlink file or final symlink; absent entry is a no-op; refuse a real directory. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-files"></a>`files(string $directory = '.', bool $recursive = false): array` | `array` | Collect regular-file relative paths from directory, optionally recursively; return sequential SORT_STRING order. PHPDoc types: `return: list<string>`. | InvalidArgumentException; RuntimeException; native iterator exceptions |
| <a id="filesystem-iterate"></a>`iterate(string $directory = '.', bool $recursive = false): Generator` | `Generator` | Yield unsorted root-relative file paths; validation is deferred and a retained generator holds iterators. PHPDoc types: `return: Generator<int, string>`. | deferred InvalidArgumentException/RuntimeException; native iterator exceptions |
| <a id="filesystem-find"></a>`find(string $pattern, array $filters = []): array` | `array` | Recursively match basename pattern and every callable filter(SplFileInfo); collect sorted list. PHPDoc types: `$filters: array<array-key, mixed>; return: list<string>`. | InvalidArgumentException; RuntimeException; iterator/callback Throwable |
| <a id="filesystem-finditerator"></a>`findIterator(string $pattern, array $filters = []): Generator` | `Generator` | Lazily recurse from root, applying basename pattern and filters before yield; no global sort. PHPDoc types: `$filters: array<array-key, mixed>; return: Generator<int, string>`. | deferred InvalidArgumentException/RuntimeException; iterator/callback Throwable |
| <a id="filesystem-deleterecursive"></a>`deleteRecursive(string $path, bool $force = false): bool` | `bool` | Remove file/link or directory; force permits non-empty deletion; return false if absent, true if removed. | InvalidArgumentException; RuntimeException; native iterator exceptions |
| <a id="filesystem-size"></a>`size(string $path): int` | `int` | Return native filesize for an existing confined path; directory sizes are OS-specific. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-lastmodified"></a>`lastModified(string $path): int` | `int` | Return Unix modification timestamp in seconds for an existing confined path. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-permissions"></a>`permissions(string $path): int` | `int` | Return file mode permission bits masked with 0777. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-changepermissions"></a>`changePermissions(string $path, int $permissions): void` | `void` | Apply permission bits 0000–0777 to an existing confined path. | InvalidArgumentException; RuntimeException |
| <a id="filesystem-stream"></a>`stream(string $path, string $mode = 'rb'): Omegaalfa\Utils\Stream\Stream` | `Omegaalfa\Utils\Stream\Stream` | Open an owned Stream; writable/update modes use destination validation and can create parent directories. | InvalidArgumentException; RuntimeException; native stream errors |

## How can I compose and verify these contracts?

Related modules: [Stream](../Stream/README.md), [Json](../Json/README.md).

Contracts exercised by existing tests: [FilesystemMoveTest.php](../../tests/Filesystem/FilesystemMoveTest.php), [FilesystemSecurityTest.php](../../tests/Filesystem/FilesystemSecurityTest.php), [FilesystemTest.php](../../tests/Filesystem/FilesystemTest.php), [FilesystemTraversalTest.php](../../tests/Filesystem/FilesystemTraversalTest.php).

[API index](../../docs/API_REFERENCE.md) · [Operational limitations](../../docs/OPERATIONS.md).
