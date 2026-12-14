<?php

declare(strict_types=1);

namespace Omegaalfa\Utils\Filesystem;

use Generator;
use FilesystemIterator;
use InvalidArgumentException;
use Omegaalfa\Utils\Stream\Stream;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

final class Filesystem
{
    private readonly string $root;

    public function __construct(?string $root = null)
    {
        $root ??= getcwd() ?: throw new RuntimeException('Unable to determine working directory.');

        if (!is_dir($root) && !@mkdir($root, 0755, true) && !is_dir($root)) {
            throw new RuntimeException("Unable to create filesystem root: {$root}");
        }

        $canonical = realpath($root);
        if ($canonical === false || !is_dir($canonical)) {
            throw new RuntimeException("Invalid filesystem root: {$root}");
        }

        $trimmed = rtrim($canonical, DIRECTORY_SEPARATOR);
        $this->root = $trimmed === '' ? DIRECTORY_SEPARATOR : $trimmed;
    }

    public function getRoot(): string
    {
        return $this->root;
    }

    /**
     * Checks an entry inside the root, including a final broken/external symlink.
     * Parent symlinks must resolve inside the root; final links are not followed.
     *
     * @throws RuntimeException For an escaping or unresolvable parent path.
     */
    public function exists(string $path): bool
    {
        $candidate = $this->entryPath($path);
        return is_link($candidate) || file_exists($candidate);
    }

    public function read(string $path): string
    {
        $resolved = $this->existingPath($path);
        if (!is_file($resolved) || !is_readable($resolved)) {
            throw new RuntimeException("Path is not a readable file: {$path}");
        }

        $contents = file_get_contents($resolved);
        if ($contents === false) {
            throw new RuntimeException("Unable to read file: {$path}");
        }

        return $contents;
    }

    public function write(
        string $path,
        string $contents,
        int $permissions = 0644,
        bool $atomic = true,
    ): void {
        $this->validatePermissions($permissions);
        $destination = $this->destinationPath($path);

        if (!$atomic) {
            if (file_put_contents($destination, $contents, LOCK_EX) === false) {
                throw new RuntimeException("Unable to write file: {$path}");
            }
            $this->applyPermissions($destination, $permissions);
            return;
        }

        $temporary = tempnam(dirname($destination), '.omega-write-');
        if ($temporary === false) {
            throw new RuntimeException("Unable to create temporary file for: {$path}");
        }

        try {
            if (file_put_contents($temporary, $contents, LOCK_EX) === false) {
                throw new RuntimeException("Unable to write temporary file for: {$path}");
            }
            $this->applyPermissions($temporary, $permissions);

            if (!@rename($temporary, $destination)) {
                throw new RuntimeException("Unable to atomically replace file: {$path}");
            }
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }

    public function createDirectory(
        string $path,
        int $permissions = 0755,
        bool $recursive = true,
    ): void {
        $this->validatePermissions($permissions);
        $directory = $this->path($path);

        if (is_dir($directory)) {
            $resolved = realpath($directory);
            if ($resolved === false || !$this->isWithinRoot($resolved)) {
                throw new RuntimeException("Directory escapes filesystem root: {$path}");
            }
            return;
        }

        $ancestor = realpath($this->existingAncestor($directory));
        if ($ancestor === false || !$this->isWithinRoot($ancestor)) {
            throw new RuntimeException("Directory escapes filesystem root: {$path}");
        }

        if (!@mkdir($directory, $permissions, $recursive) && !is_dir($directory)) {
            throw new RuntimeException("Unable to create directory: {$path}");
        }
    }

    /**
     * Copies a file and applies its permission bits (0777 mask) after copying.
     * This is not atomic: copy/chmod failure can leave a partial or complete
     * destination. No permission-window or crash-durability guarantee is made.
     */
    public function copy(string $source, string $destination, bool $overwrite = false): void
    {
        $sourcePath = $this->existingPath($source);
        if (!is_file($sourcePath)) {
            throw new RuntimeException("Source is not a file: {$source}");
        }

        $destinationPath = $this->destinationPath($destination);
        if (!$overwrite && (file_exists($destinationPath) || is_link($destinationPath))) {
            throw new RuntimeException("Destination already exists: {$destination}");
        }
        if (!@copy($sourcePath, $destinationPath)) {
            throw new RuntimeException("Unable to copy {$source} to {$destination}.");
        }

        $permissions = fileperms($sourcePath);
        if ($permissions === false || !@chmod($destinationPath, $permissions & 0777)) {
            throw new RuntimeException("Unable to preserve permissions while copying {$source}.");
        }
    }

    /**
     * Tries rename first. Overwrite fallback backs up the destination and attempts
     * rollback if moving the source fails. Fallback is not atomic; failed rollback
     * leaves the old destination in a .omega-move-* backup for manual recovery.
     * Cleanup failure may throw after the move has completed. No fsync guarantee.
     */
    public function move(string $source, string $destination, bool $overwrite = false): void
    {
        $sourcePath = $this->existingPath($source);
        $destinationPath = $this->destinationPath($destination);

        if (!file_exists($destinationPath) && !is_link($destinationPath)) {
            if (!@rename($sourcePath, $destinationPath)) {
                throw new RuntimeException("Unable to move {$source} to {$destination}.");
            }
            return;
        }

        if (!$overwrite) {
            throw new RuntimeException("Destination already exists: {$destination}");
        }
        if (is_dir($destinationPath) || !is_file($sourcePath)) {
            throw new RuntimeException('Overwrite move supports files only.');
        }

        if (@rename($sourcePath, $destinationPath)) {
            return;
        }

        $backup = tempnam(dirname($destinationPath), '.omega-move-');
        if ($backup === false || !@unlink($backup)) {
            throw new RuntimeException("Unable to prepare destination backup: {$destination}");
        }
        if (!@rename($destinationPath, $backup)) {
            throw new RuntimeException("Unable to preserve destination: {$destination}");
        }

        if (!@rename($sourcePath, $destinationPath)) {
            if (!@rename($backup, $destinationPath)) {
                throw new RuntimeException(
                    "Move failed and destination rollback also failed: {$destination}"
                );
            }
            throw new RuntimeException("Unable to move {$source} to {$destination}; destination restored.");
        }

        if (!@unlink($backup)) {
            throw new RuntimeException(
                "Move completed but the destination backup could not be removed: {$backup}"
            );
        }
    }

    /**
     * Unlinks a file or final symlink without following its destination.
     * Parent traversal is confined, including when the final entry is missing.
     */
    public function delete(string $path): void
    {
        $candidate = $this->entryPath($path);
        if (!file_exists($candidate) && !is_link($candidate)) {
            return;
        }
        if (is_dir($candidate) && !is_link($candidate)) {
            throw new RuntimeException("Refusing to delete directory as file: {$path}");
        }
        if (!@unlink($candidate)) {
            throw new RuntimeException("Unable to delete file: {$path}");
        }
    }

    /**
     * Lists regular files with resolvable in-root targets; skips external/broken
     * symlinks and does not recurse through directory symlinks.
     *
     * @return list<string>
     */
    public function files(string $directory = '.', bool $recursive = false): array
    {
        $files = iterator_to_array($this->iterate($directory, $recursive), preserve_keys: false);
        sort($files, SORT_STRING);
        return $files;
    }

    /**
     * Yields root-relative regular-file paths in filesystem discovery order.
     * Validation and I/O start on the first advance, not when obtaining the generator.
     * No result array is built. A suspended generator retains its iterators until
     * resumed, exhausted, or destroyed; break alone does not close a retained generator.
     *
     * @return Generator<int, string> Sequential keys and forward-slash paths; not sorted.
     */
    public function iterate(string $directory = '.', bool $recursive = false): Generator
    {
        $resolved = $this->existingPath($directory);
        if (!is_dir($resolved)) {
            throw new RuntimeException("Path is not a directory: {$directory}");
        }
        yield from $this->walkFiles($resolved, $recursive);
    }

    /**
     * Returns every file under the root whose basename matches a glob-like
     * pattern (`*` and `?` wildcards) and accepted by every filter.
     * External/broken symlinks are excluded before callbacks; directory symlinks
     * are not traversed. Path checks cannot eliminate concurrent TOCTOU changes.
     *
     * @param string $pattern Glob-like pattern applied to each file basename.
     * @param array<array-key, mixed> $filters List of callables receiving each candidate SplFileInfo.
     * @return list<string> Root-relative paths using forward slashes, in sort order.
     */
    public function find(string $pattern, array $filters = []): array
    {
        $files = iterator_to_array($this->findIterator($pattern, $filters), preserve_keys: false);
        sort($files, SORT_STRING);
        return $files;
    }

    /**
     * Yields matching paths recursively from the root in discovery order.
     * Pattern/filter validation is deferred until the first advance. Callbacks
     * receive SplFileInfo only after confinement, file-type and basename checks.
     * Filter order, truthiness and exceptions follow find(). No snapshot is taken.
     *
     * @param array<array-key, mixed> $filters Callables receiving each candidate SplFileInfo.
     * @return Generator<int, string> Sequential keys and forward-slash paths; not sorted.
     */
    public function findIterator(string $pattern, array $filters = []): Generator
    {
        if ($pattern === '' || str_contains($pattern, "\0")) {
            throw new InvalidArgumentException('Filesystem pattern cannot be empty or contain NUL bytes.');
        }
        $callbacks = [];
        foreach ($filters as $filter) {
            if (!is_callable($filter)) {
                throw new InvalidArgumentException('Filesystem filters must be callable.');
            }
            $callbacks[] = $filter;
        }
        yield from $this->walkFiles($this->root, true, self::globToRegex($pattern), $callbacks);
    }

    /**
     * @param list<callable(SplFileInfo): mixed> $filters
     * @return Generator<int, string>
     */
    private function walkFiles(
        string $directory,
        bool $recursive,
        ?string $regex = null,
        array $filters = [],
    ): Generator {
        $canonicalDirectory = realpath($directory);
        if ($canonicalDirectory !== false && !$this->isWithinRoot($canonicalDirectory)) {
            throw new RuntimeException("Directory escapes filesystem root: {$directory}");
        }
        try {
            $iterator = $recursive
                ? new RecursiveIteratorIterator(
                    new RecursiveCallbackFilterIterator(
                        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
                        $this->allowTraversalEntry(...),
                    ),
                    RecursiveIteratorIterator::LEAVES_ONLY,
                )
                : new FilesystemIterator($directory, FilesystemIterator::SKIP_DOTS | FilesystemIterator::CURRENT_AS_FILEINFO);

            foreach ($iterator as $file) {
                assert($file instanceof SplFileInfo);
                $canonical = $file->getRealPath();
                if ($canonical === false || !$this->isWithinRoot($canonical) || !$file->isFile()) {
                    continue;
                }
                if ($regex !== null && !preg_match($regex, $file->getFilename())) {
                    continue;
                }
                foreach ($filters as $filter) {
                    if (!$filter($file)) {
                        continue 2;
                    }
                }
                yield str_replace(DIRECTORY_SEPARATOR, '/', $this->relativeFromRoot($file->getPathname()));
            }
        } finally {
            unset($iterator);
        }
    }

    /** Validates directories before SPL descends; never follows directory symlinks. */
    private function allowTraversalEntry(SplFileInfo $file): bool
    {
        if (!$file->isDir()) {
            return true;
        }
        if ($file->isLink()) {
            return false;
        }
        $canonical = $file->getRealPath();
        if ($canonical === false) {
            throw new \UnexpectedValueException('Unable to resolve directory: ' . $file->getPathname());
        }
        if (!$this->isWithinRoot($canonical)) {
            throw new RuntimeException('Directory escapes filesystem root: ' . $file->getPathname());
        }
        return true;
    }

    /**
     * Deletes a file, symbolic link or directory tree and reports whether
     * anything was removed. Directories are only emptied when $force is true,
     * and symbolic links are always unlinked without following them.
     * Parent traversal must resolve inside the root, even for missing entries.
     */
    public function deleteRecursive(string $path, bool $force = false): bool
    {
        $candidate = $this->entryPath($path);
        if (!file_exists($candidate) && !is_link($candidate)) {
            return false;
        }

        if (is_link($candidate)) {
            if (!@unlink($candidate)) {
                throw new RuntimeException("Unable to delete symbolic link: {$path}");
            }

            return true;
        }

        if (!is_dir($candidate)) {
            if (!@unlink($candidate)) {
                throw new RuntimeException("Unable to delete file: {$path}");
            }

            return true;
        }

        $resolved = realpath($candidate);
        if ($resolved === false || !$this->isWithinRoot($resolved)) {
            throw new RuntimeException("Path does not exist inside filesystem root: {$path}");
        }

        if (!$force) {
            $contents = new \FilesystemIterator($resolved, \FilesystemIterator::SKIP_DOTS);
            if ($contents->valid()) {
                throw new RuntimeException("Refusing to delete non-empty directory without force: {$path}");
            }
        } else {
            $children = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($resolved, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST,
            );

            foreach ($children as $child) {
                assert($child instanceof SplFileInfo);
                $child->isDir() && !$child->isLink()
                    ? $this->removeEmptyDirectory($child->getPathname(), $path)
                    : $this->removeLinkOrFile($child->getPathname(), $path);
            }
        }

        $this->removeEmptyDirectory($resolved, $path);

        return true;
    }

    public function size(string $path): int
    {
        $size = filesize($this->existingPath($path));
        if ($size === false) {
            throw new RuntimeException("Unable to determine file size: {$path}");
        }

        return $size;
    }

    public function lastModified(string $path): int
    {
        $timestamp = filemtime($this->existingPath($path));
        if ($timestamp === false) {
            throw new RuntimeException("Unable to determine modification time: {$path}");
        }

        return $timestamp;
    }

    public function permissions(string $path): int
    {
        $permissions = fileperms($this->existingPath($path));
        if ($permissions === false) {
            throw new RuntimeException("Unable to determine permissions: {$path}");
        }

        return $permissions & 0777;
    }

    public function changePermissions(string $path, int $permissions): void
    {
        $resolved = $this->existingPath($path);
        $this->applyPermissions($resolved, $permissions);
    }

    public function stream(string $path, string $mode = 'rb'): Stream
    {
        $resolved = str_contains($mode, 'w')
            || str_contains($mode, 'a')
            || str_contains($mode, 'x')
            || str_contains($mode, 'c')
            || str_contains($mode, '+')
            ? $this->destinationPath($path)
            : $this->existingPath($path);

        return new Stream($resolved, $mode);
    }

    private function path(string $path): string
    {
        if ($path === '' || str_contains($path, "\0")) {
            throw new InvalidArgumentException('Filesystem path cannot be empty or contain NUL bytes.');
        }

        $path = str_replace('\\', '/', $path);
        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:\//D', $path) === 1) {
            throw new InvalidArgumentException('Filesystem path must be relative to the configured root.');
        }

        $segments = [];
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                throw new InvalidArgumentException('Parent directory traversal is not allowed.');
            }
            $segments[] = $segment;
        }

        return $segments === []
            ? $this->root
            : $this->absolute(implode(DIRECTORY_SEPARATOR, $segments));
    }

    private function absolute(string $relative): string
    {
        return $this->rootPrefix() . $relative;
    }

    private function rootPrefix(): string
    {
        return rtrim($this->root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    }

    private function relativeFromRoot(string $absolute): string
    {
        return substr($absolute, strlen($this->rootPrefix()));
    }

    private function existingAncestor(string $absolute): string
    {
        $current = $absolute;
        while (!file_exists($current) && !is_link($current)) {
            $parent = dirname($current);
            if ($parent === $current) {
                return $current;
            }
            $current = $parent;
        }

        return $current;
    }

    /**
     * Validates parent traversal while preserving the final directory entry.
     * Final symlinks, including external or broken links, can be inspected or
     * unlinked without resolving their targets. This does not prevent TOCTOU.
     */
    private function entryPath(string $path): string
    {
        $candidate = $this->path($path);
        $parent = $candidate === $this->root ? $this->root : dirname($candidate);
        $ancestor = realpath($this->existingAncestor($parent));
        if ($ancestor === false || !$this->isWithinRoot($ancestor)) {
            throw new RuntimeException("Parent path escapes filesystem root: {$path}");
        }
        return $candidate;
    }

    private function existingPath(string $path): string
    {
        $candidate = $this->path($path);
        $resolved = realpath($candidate);

        if ($resolved === false || !$this->isWithinRoot($resolved)) {
            throw new RuntimeException("Path does not exist inside filesystem root: {$path}");
        }

        return $resolved;
    }

    private function destinationPath(string $path): string
    {
        $destination = $this->path($path);
        $parent = dirname($destination);
        $relativeParent = $this->relativeFromRoot($parent);
        $this->createDirectory($relativeParent === '' ? '.' : $relativeParent);

        $canonicalParent = realpath($parent);
        if ($canonicalParent === false || !$this->isWithinRoot($canonicalParent)) {
            throw new RuntimeException("Destination escapes filesystem root: {$path}");
        }

        if (is_link($destination)) {
            $resolved = realpath($destination);
            if ($resolved === false) {
                throw new RuntimeException("Destination is an unresolvable symbolic link: {$path}");
            }
            if (!$this->isWithinRoot($resolved)) {
                throw new RuntimeException("Destination escapes filesystem root: {$path}");
            }

            return $resolved;
        }

        return $destination;
    }

    private function isWithinRoot(string $path): bool
    {
        return $path === $this->root
            || str_starts_with($path, $this->rootPrefix());
    }

    private function applyPermissions(string $path, int $permissions): void
    {
        $this->validatePermissions($permissions);
        if (!@chmod($path, $permissions)) {
            throw new RuntimeException("Unable to change permissions: {$path}");
        }
    }

    private function validatePermissions(int $permissions): void
    {
        if ($permissions < 0 || $permissions > 0777) {
            throw new InvalidArgumentException('Permissions must be between 0000 and 0777.');
        }
    }

    private function removeLinkOrFile(string $absolute, string $path): void
    {
        if (!@unlink($absolute)) {
            throw new RuntimeException("Unable to delete file: {$path}");
        }
    }

    private function removeEmptyDirectory(string $absolute, string $path): void
    {
        if (!@rmdir($absolute)) {
            throw new RuntimeException("Unable to delete directory: {$path}");
        }
    }

    private static function globToRegex(string $pattern): string
    {
        $quoted = preg_quote($pattern, '/');

        return '/^' . strtr($quoted, ['\*' => '.*', '\?' => '.']) . '$/D';
    }
}
