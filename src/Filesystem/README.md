# Filesystem operations under a root

[English](README.md) | [Português (Brasil)](../../docs/pt-BR/modules/Filesystem.md)

This `omegaalfa/utils` component supports PHP 8.4, 8.5, and 8.6 and has no external runtime packages. See the [main README](../../README.md) for installation and extension requirements.

## Usage

Save this example as `example.php` at the application root (the directory containing `vendor/`) and run `php example.php` there. It also works in this checkout after `composer install`.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Filesystem\Filesystem;

require getcwd() . '/vendor/autoload.php';

try {
    $root = sys_get_temp_dir() . '/utils-doc-' . bin2hex(random_bytes(8));
    $fs = new Filesystem($root);
    try {
        $fs->write('reports/example.txt', 'Ada');
        echo $fs->read('reports/example.txt'), PHP_EOL;
        var_export($fs->find('*.txt'));
    } finally {
        $fs->deleteRecursive('reports', force: true);
        rmdir($root);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Contracts to preserve

The canonical root defaults to the current directory and missing directories are created. NUL bytes, traversal, and resolved destinations outside the root are rejected. write() intentionally replaces content, using a temporary file and same-directory rename by default. copy()/move() require overwrite:true for an existing destination. move() tries rename then backup/rollback; failures can leave backups requiring operational inspection. files()/find() return sorted relative paths; find() matches basenames and accepts callable filters. delete() refuses directories; deleteRecursive() does not follow symlinks and requires force for non-empty directories.

## Errors and limitations

InvalidArgumentException is thrown for invalid paths, permissions, patterns, or filters; RuntimeException for confinement or I/O failures. Path guards are not a sandbox against concurrent hostile writers (TOCTOU). Use a private root. Atomicity/durability depend on the filesystem; fsync, transactions, and network filesystem behavior are not guaranteed.

## API reference

The [complete API reference](../../docs/API_REFERENCE.md) lists declared methods, named parameters, defaults, types, public properties, and PHPDoc annotations. See also the [module source](.) and [operational limitations](../../docs/OPERATIONS.md).

## Symlinks and confinement

Parent components must resolve inside the configured root. `exists()`, `delete()`
and `deleteRecursive()` reject external or broken intermediate symlinks, even if
the final entry is missing. Ordinary missing paths inside the root keep their
existing false/no-op behavior. Final symlinks (including external, chained, and
broken ones) remain inspectable with `exists()` and removable by the delete APIs
without following their targets. Recursive deletion does not follow nested links.

Reads, metadata, copy/move sources, and write destinations must resolve inside
the root. Internal symlink chains and new destinations under internal directories
remain supported. `createDirectory()` also checks already-existing directories.
`files()` and `find()` omit external or broken file links; `find()` performs that
check before calling filters. Directory symlinks are not recursively traversed.
The configured root itself is canonicalized at construction and defines the
trusted boundary. These checks are not a sandbox: concurrent path replacement
between validation and I/O remains a TOCTOU risk. Use directories whose writers
you trust.

## Copy permissions and move failures

`copy()` preserves source permission bits masked to 0777, including overwrite
through an internal destination symlink. It does not preserve ownership, ACLs,
or special permission bits. Copy and chmod are separate steps; a failure can
leave copied/partial data and there is no guarantee against temporary permission
exposure. The operation is not an atomic replacement or durable transaction.

`move()` first tries native rename. Atomicity depends on the OS/filesystem;
cross-filesystem behavior is not promised to be atomic. On overwrite fallback,
the destination is moved to a `.omega-move-*` backup before moving the source.
A source-move failure attempts to restore the backup. If rollback also fails,
the backup remains for manual recovery and the destination may be absent. A
backup-cleanup failure throws after the new destination is already installed.
Exceptions therefore do not imply that nothing changed. Inspect source,
destination, and backups after failure. There is no fsync or crash-recovery
protocol. Source symlinks continue to resolve to their in-root target, preserving
existing copy/move behavior.

## Incremental traversal

`iterate(string $directory = '.', bool $recursive = false): Generator` and
`findIterator(string $pattern, array $filters = []): Generator` yield sequential
integer keys and root-relative forward-slash paths in discovery order. They do
not build a result array or sort globally. Existing files()/find() collect the
shared traversal and preserve SORT_STRING list ordering and eager validation.

Generator validation starts on first advance. findIterator() recursively matches
basenames using * and ?, then applies callable SplFileInfo filters in order
before yield. Confinement and regular-file checks precede callbacks. External
and broken file links are skipped; directory symlinks are not descended into.
The view is live and does not eliminate concurrent TOCTOU changes. Native
permission/iterator and callback exceptions propagate.

A retained generator keeps its directory iterators open after break. Exhaust it
or release its last reference in finally; unset does not release other aliases.
Consumer exceptions need the same finally cleanup. Lazy traversal has no global
ordering guarantee and is not an ordered-query substitute.

The following complete example uses incremental filtering and closes both the
stream and generator before removing its private fixture root:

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

[Recorded benchmark results](../../benchmarks/results/SUMMARY.md#lazy-filesystem-traversal)
include memory and first-result latency with their ordering/cache limitations.
Collection stopped at user request; the complete benchmark matrix is not approved.
