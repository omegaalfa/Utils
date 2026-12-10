<?php

declare(strict_types=1);

namespace Tests\Filesystem;

use InvalidArgumentException;
use Omegaalfa\Utils\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class FilesystemTest extends TestCase
{
    private string $root;
    private Filesystem $filesystem;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/omega-fs-' . bin2hex(random_bytes(8));
        $this->filesystem = new Filesystem($this->root);
    }

    protected function tearDown(): void
    {
        if (!is_dir($this->root)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($iterator as $item) {
            assert($item instanceof \SplFileInfo);
            $item->isDir() && !$item->isLink()
                ? rmdir($item->getPathname())
                : unlink($item->getPathname());
        }
        rmdir($this->root);
    }

    public function testWritesReadsAndReportsMetadata(): void
    {
        $this->filesystem->write('storage/log.txt', 'Conteúdo');

        self::assertTrue($this->filesystem->exists('storage/log.txt'));
        self::assertSame('Conteúdo', $this->filesystem->read('storage/log.txt'));
        self::assertSame(strlen('Conteúdo'), $this->filesystem->size('storage/log.txt'));
        self::assertGreaterThan(0, $this->filesystem->lastModified('storage/log.txt'));
        self::assertSame(realpath($this->root), $this->filesystem->getRoot());
    }

    public function testCreatesMissingRootAndRejectsListingAFile(): void
    {
        $nestedRoot = $this->root . '/new-root';
        $filesystem = new Filesystem($nestedRoot);
        self::assertDirectoryExists($nestedRoot);
        $filesystem->write('file.txt', 'payload');

        $this->expectException(RuntimeException::class);
        $filesystem->files('file.txt');
    }

    public function testSupportsNonAtomicWriteAndPermissions(): void
    {
        $this->filesystem->write('plain.txt', 'first', 0600, atomic: false);
        $this->filesystem->write('plain.txt', 'second', 0640, atomic: false);

        self::assertSame('second', $this->filesystem->read('plain.txt'));

        if (PHP_OS_FAMILY !== 'Windows') {
            self::assertSame(0640, $this->filesystem->permissions('plain.txt'));
            $this->filesystem->changePermissions('plain.txt', 0600);
            self::assertSame(0600, $this->filesystem->permissions('plain.txt'));
        }
    }

    public function testCopiesMovesAndDeletesFiles(): void
    {
        $this->filesystem->write('source.txt', 'payload');
        $this->filesystem->copy('source.txt', 'backup/source.txt');

        self::assertSame('payload', $this->filesystem->read('backup/source.txt'));

        $this->filesystem->move('backup/source.txt', 'archive/final.txt');
        self::assertFalse($this->filesystem->exists('backup/source.txt'));
        self::assertSame('payload', $this->filesystem->read('archive/final.txt'));

        $this->filesystem->delete('source.txt');
        $this->filesystem->delete('source.txt');
        self::assertFalse($this->filesystem->exists('source.txt'));
    }

    public function testMovesDirectoriesAndRejectsReplacingADirectory(): void
    {
        $this->filesystem->write('source/nested/file.txt', 'payload');
        $this->filesystem->move('source', 'archive');

        self::assertFalse($this->filesystem->exists('source'));
        self::assertSame('payload', $this->filesystem->read('archive/nested/file.txt'));

        $this->filesystem->write('file.txt', 'payload');
        $this->filesystem->createDirectory('directory');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Overwrite move supports files only.');
        $this->filesystem->move('file.txt', 'directory', overwrite: true);
    }

    public function testCopyPreservesSourcePermissions(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Permission bits differ on Windows.');
        }

        $this->filesystem->write('source.txt', 'payload', 0600);
        $this->filesystem->copy('source.txt', 'copy.txt');

        self::assertSame(0600, $this->filesystem->permissions('copy.txt'));
    }

    public function testCopyThroughAnInRootSymlinkAndMoveOverwriteRules(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Symbolic link setup differs on Windows.');
        }

        $this->filesystem->write('source.txt', 'replacement');
        $this->filesystem->write('target.txt', 'original');
        symlink($this->root . '/target.txt', $this->root . '/target-alias.txt');

        $this->filesystem->copy('source.txt', 'target-alias.txt', overwrite: true);
        self::assertSame('replacement', $this->filesystem->read('target.txt'));
        self::assertTrue(is_link($this->root . '/target-alias.txt'));

        try {
            $this->filesystem->move('source.txt', 'target.txt');
            self::fail('Move must not overwrite an existing destination by default.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('Destination already exists', $exception->getMessage());
        }

        self::assertSame('replacement', $this->filesystem->read('source.txt'));
    }

    public function testOverwriteMustBeExplicit(): void
    {
        $this->filesystem->write('first.txt', 'first');
        $this->filesystem->write('second.txt', 'second');

        try {
            $this->filesystem->copy('first.txt', 'second.txt');
            self::fail('Copy should not overwrite by default.');
        } catch (RuntimeException) {
            self::addToAssertionCount(1);
        }

        $this->filesystem->copy('first.txt', 'second.txt', overwrite: true);
        self::assertSame('first', $this->filesystem->read('second.txt'));

        $this->filesystem->write('third.txt', 'third');
        $this->filesystem->move('third.txt', 'second.txt', overwrite: true);
        self::assertSame('third', $this->filesystem->read('second.txt'));
    }

    public function testRejectedOverwritePreservesDestination(): void
    {
        $this->filesystem->createDirectory('source-directory');
        $this->filesystem->write('destination.txt', 'keep me');

        try {
            $this->filesystem->move('source-directory', 'destination.txt', overwrite: true);
            self::fail('A directory must not overwrite a file destination.');
        } catch (RuntimeException) {
            self::assertSame('keep me', $this->filesystem->read('destination.txt'));
            self::assertTrue($this->filesystem->exists('source-directory'));
        }
    }

    public function testFindsFilesDeterministically(): void
    {
        $this->filesystem->write('root.txt', '');
        $this->filesystem->write('nested/b.txt', '');
        $this->filesystem->write('nested/a.txt', '');

        self::assertSame(['root.txt'], $this->filesystem->files());
        self::assertSame(
            ['nested/a.txt', 'nested/b.txt', 'root.txt'],
            $this->filesystem->files('.', recursive: true),
        );
    }

    public function testCreatesDirectoriesAndStreamsFiles(): void
    {
        $this->filesystem->createDirectory('data/deep');
        $stream = $this->filesystem->stream('data/deep/value.txt', 'w+b');

        $stream->write('streamed');
        $stream->rewind();
        self::assertSame('streamed', $stream->getContents());
        $stream->close();
    }

    public function testStreamReadRejectsMissingPath(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('does not exist inside filesystem root');
        $this->filesystem->stream('missing.txt');
    }

    public function testStreamSupportsAppendExclusiveCreateAndUpdateModes(): void
    {
        $this->filesystem->write('append.txt', 'old');
        $append = $this->filesystem->stream('append.txt', 'ab');
        $append->write('-new');
        $append->close();
        self::assertSame('old-new', $this->filesystem->read('append.txt'));

        foreach (['exclusive.txt' => 'x+b', 'create.txt' => 'c+b'] as $path => $mode) {
            $stream = $this->filesystem->stream($path, $mode);
            $stream->write('created');
            $stream->close();
            self::assertSame('created', $this->filesystem->read($path));
        }

        $this->filesystem->write('update.txt', 'before');
        $update = $this->filesystem->stream('update.txt', 'r+b');
        $update->write('after!');
        $update->close();
        self::assertSame('after!', $this->filesystem->read('update.txt'));
    }

    public function testRejectsTraversalAbsolutePathsAndNulBytes(): void
    {
        foreach (['../secret', '/etc/passwd', "bad\0path"] as $path) {
            try {
                $this->filesystem->read($path);
                self::fail("Path {$path} should be rejected.");
            } catch (InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function testRejectsSymlinkEscape(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Symbolic link setup differs on Windows.');
        }

        $outside = sys_get_temp_dir() . '/omega-fs-outside-' . bin2hex(random_bytes(4));
        mkdir($outside, 0700);
        file_put_contents($outside . '/secret.txt', 'secret');
        symlink($outside, $this->root . '/link');

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('does not exist inside filesystem root');
            $this->filesystem->read('link/secret.txt');
        } finally {
            unlink($this->root . '/link');
            unlink($outside . '/secret.txt');
            rmdir($outside);
        }
    }

    public function testRejectsSymlinkWriteEscape(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Symbolic link setup differs on Windows.');
        }

        $outside = sys_get_temp_dir() . '/omega-fs-outside-' . bin2hex(random_bytes(4));
        mkdir($outside, 0700);
        $target = $outside . '/secret.txt';
        file_put_contents($target, 'secret');
        symlink($target, $this->root . '/out.txt');
        $this->filesystem->write('source.txt', 'payload');

        try {
            foreach (
                [
                    fn () => $this->filesystem->copy('source.txt', 'out.txt', overwrite: true),
                    fn () => $this->filesystem->write('out.txt', 'pwned', atomic: false),
                    fn () => $this->filesystem->write('out.txt', 'pwned'),
                    fn () => $this->filesystem->stream('out.txt', 'wb'),
                ] as $attempt
            ) {
                try {
                    $attempt();
                    self::fail('Writing through a symlink that escapes the root must be rejected.');
                } catch (RuntimeException $exception) {
                    self::assertSame('Destination escapes filesystem root: out.txt', $exception->getMessage());
                }
            }

            self::assertSame('secret', file_get_contents($target));
        } finally {
            unlink($this->root . '/out.txt');
            unlink($this->root . '/source.txt');
            unlink($target);
            rmdir($outside);
        }
    }

    public function testRejectsDirectoryCreationThroughEscapingSymlink(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Symbolic link setup differs on Windows.');
        }

        $outside = sys_get_temp_dir() . '/omega-fs-outside-' . bin2hex(random_bytes(4));
        mkdir($outside, 0700);
        symlink($outside, $this->root . '/link');

        try {
            try {
                $this->filesystem->createDirectory('link/inner');
                self::fail('Directory creation through an escaping symlink must be rejected.');
            } catch (RuntimeException $exception) {
                self::assertSame('Directory escapes filesystem root: link/inner', $exception->getMessage());
            }

            self::assertFalse(is_dir($outside . '/inner'));
        } finally {
            unlink($this->root . '/link');
            rmdir($outside);
        }
    }

    public function testSupportsFilesystemRoot(): void
    {
        $filesystem = new Filesystem('/');

        self::assertSame('/', $filesystem->getRoot());
    }

    public function testRefusesDirectoryDeletionThroughFileApi(): void
    {
        $this->filesystem->createDirectory('directory');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Refusing to delete directory');
        $this->filesystem->delete('directory');
    }

    public function testReportsVirtualFilesystemWriteAndMoveFailures(): void
    {
        $proc = new Filesystem('/proc');
        set_error_handler(static fn (): bool => true);
        try {
            try {
                $proc->write('omegaalfa-utils-phase3', 'payload', atomic: false);
                self::fail('A non-atomic procfs write must fail.');
            } catch (RuntimeException $exception) {
                self::assertStringContainsString('Unable to write file', $exception->getMessage());
            }

            try {
                $proc->move('self/status', 'omegaalfa-utils-phase3-move');
                self::fail('Moving a procfs entry must fail.');
            } catch (RuntimeException $exception) {
                self::assertStringContainsString('Unable to move', $exception->getMessage());
            }
        } finally {
            restore_error_handler();
        }
    }

    public function testOverwriteMoveReportsFailureToPreserveReadOnlyDestination(): void
    {
        if (!is_file('/proc/self/status') || !is_file('/proc/version')) {
            self::markTestSkipped('Requires Linux procfs.');
        }
        $proc = new Filesystem('/proc');
        $before = $proc->read('version');
        set_error_handler(static fn (): bool => true);
        try {
            try {
                $proc->move('self/status', 'version', overwrite: true);
                self::fail('Read-only procfs entries cannot be replaced.');
            } catch (RuntimeException $exception) {
                self::assertStringContainsString('Move failed and destination rollback also failed', $exception->getMessage());
                self::assertSame($before, $proc->read('version'));
                self::assertTrue($proc->exists('self/status'));
            }
        } finally {
            restore_error_handler();
        }
    }

    public function testFindSkipsNamedPipesWithoutOpeningThem(): void
    {
        if (!function_exists('posix_mkfifo')) {
            self::markTestSkipped('Requires POSIX named pipes.');
        }
        self::assertTrue(posix_mkfifo($this->root . '/pipe.txt', 0600));
        $this->filesystem->write('regular.txt', 'payload');
        self::assertSame(['regular.txt'], $this->filesystem->find('*.txt'));
    }

    public function testReportsCopyAndSymlinkFailuresOnVirtualFilesystem(): void
    {
        $proc = new Filesystem('/proc');
        set_error_handler(static fn (): bool => true);
        try {
            try {
                $proc->copy('self/status', 'omegaalfa-utils-phase3-copy');
                self::fail('Copying a procfs entry must fail.');
            } catch (RuntimeException $exception) {
                self::assertStringContainsString('Unable to copy', $exception->getMessage());
            }

            try {
                $proc->deleteRecursive('self/fd/1');
                self::fail('Deleting a procfs descriptor link must fail.');
            } catch (RuntimeException $exception) {
                self::assertStringContainsString('symbolic link', $exception->getMessage());
            }
        } finally {
            restore_error_handler();
        }
    }


    public function testReportsNativeFailuresForVirtualFilesystemEntries(): void
    {
        $proc = new Filesystem('/proc');

        foreach (
            [
                static fn () => $proc->delete('self/status'),
                static fn () => $proc->deleteRecursive('self/status'),
                static fn () => $proc->changePermissions('self/status', 0600),
            ] as $operation
        ) {
            try {
                $operation();
                self::fail('The virtual filesystem operation must fail.');
            } catch (RuntimeException) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function testRejectsInvalidPermissions(): void
    {
        $this->filesystem->write('file.txt', 'data');

        foreach (['file.txt', 'new.txt'] as $path) {
            try {
                $path === 'file.txt'
                    ? $this->filesystem->changePermissions($path, 01000)
                    : $this->filesystem->write($path, 'must not be written', 01000);
                self::fail('Invalid permissions should fail before mutation.');
            } catch (InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }

        self::assertFalse($this->filesystem->exists('new.txt'));
    }

    public function testFindMatchesGlobPatternsAndFilters(): void
    {
        $this->filesystem->write('notes.txt', 'a');
        $this->filesystem->write('readme.md', 'b');
        $this->filesystem->write('nested/deep/notes.txt', 'c');
        $this->filesystem->write('nested/other.txt', 'd');

        self::assertSame(
            ['nested/deep/notes.txt', 'nested/other.txt', 'notes.txt'],
            $this->filesystem->find('*.txt'),
        );
        self::assertSame(['readme.md'], $this->filesystem->find('readme.*'));
        self::assertSame(
            ['nested/deep/notes.txt', 'notes.txt'],
            $this->filesystem->find('note?.txt'),
        );
        self::assertSame(
            ['nested/deep/notes.txt'],
            $this->filesystem->find('*.txt', [
                static fn (\SplFileInfo $file): bool => str_contains($file->getPathname(), 'deep'),
            ]),
        );
        self::assertSame([], $this->filesystem->find('*.csv'));
    }

    public function testFindRejectsInvalidPatternsAndFilters(): void
    {
        try {
            $this->filesystem->find('');
            self::fail('An empty pattern must be rejected.');
        } catch (InvalidArgumentException) {
            self::addToAssertionCount(1);
        }

        $this->expectException(InvalidArgumentException::class);
        $this->filesystem->find('*.txt', ['not-callable']);
    }

    public function testFindRejectsNulAndAcceptsMultipleFilters(): void
    {
        $this->filesystem->write('alpha.txt', 'alpha');
        $this->filesystem->write('beta.txt', 'beta');

        self::assertSame(
            ['alpha.txt'],
            $this->filesystem->find('*.txt', [
                static fn (\SplFileInfo $file): bool => str_starts_with($file->getFilename(), 'a'),
                static fn (\SplFileInfo $file): bool => $file->getSize() > 0,
            ]),
        );

        $this->expectException(InvalidArgumentException::class);
        $this->filesystem->find("*.txt\0");
    }

    public function testRejectsDirectoryReadsAndFileListings(): void
    {
        $this->filesystem->createDirectory('directory');

        try {
            $this->filesystem->read('directory');
            self::fail('Directories are not readable files.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('not a readable file', $exception->getMessage());
        }

        $this->expectException(RuntimeException::class);
        $this->filesystem->files('missing-directory');
    }

    public function testFilesystemRejectsFailedDirectoryAndAtomicWriteOperations(): void
    {
        $this->filesystem->write('regular-file', 'data');

        try {
            $this->filesystem->createDirectory('regular-file/child');
            self::fail('A file cannot be used as a parent directory.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('Unable to create directory', $exception->getMessage());
        }

        $this->filesystem->createDirectory('existing-directory');
        try {
            $this->filesystem->write('existing-directory', 'data');
            self::fail('An atomic file write cannot replace a directory.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('atomically replace file', $exception->getMessage());
        }
    }

    public function testRejectsBrokenSymlinkDestinationsAndReportsLinksAsExisting(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Symbolic link setup differs on Windows.');
        }

        symlink($this->root . '/missing-target', $this->root . '/broken-link');
        self::assertTrue($this->filesystem->exists('broken-link'));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('unresolvable symbolic link');
        $this->filesystem->write('broken-link', 'data');
    }

    public function testCopyRequiresAFileAndExplicitOverwrite(): void
    {
        $this->filesystem->createDirectory('directory');
        try {
            $this->filesystem->copy('directory', 'copy');
            self::fail('Directories cannot be copied as files.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('Source is not a file', $exception->getMessage());
        }

        $this->filesystem->write('source.txt', 'source');
        $this->filesystem->write('target.txt', 'target');

        $this->expectException(RuntimeException::class);
        $this->filesystem->copy('source.txt', 'target.txt');
    }

    public function testCopyingAFileOntoItselfReportsTheUnderlyingFailure(): void
    {
        $this->filesystem->write('same.txt', 'preserve');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to copy same.txt to same.txt.');
        $this->filesystem->copy('same.txt', 'same.txt', overwrite: true);
    }

    public function testDeleteRecursiveHandlesFilesAndDirectories(): void
    {
        $this->filesystem->write('file.txt', 'data');
        self::assertTrue($this->filesystem->deleteRecursive('file.txt'));
        self::assertFalse($this->filesystem->deleteRecursive('file.txt'));
        self::assertFalse($this->filesystem->deleteRecursive('missing'));

        $this->filesystem->createDirectory('empty');
        self::assertTrue($this->filesystem->deleteRecursive('empty'));
        self::assertFalse($this->filesystem->exists('empty'));
    }

    public function testDeleteRecursiveRequiresForceForNonEmptyDirectories(): void
    {
        $this->filesystem->write('tree/inner/file.txt', 'data');

        try {
            $this->filesystem->deleteRecursive('tree');
            self::fail('A non-empty directory must require force.');
        } catch (RuntimeException $exception) {
            self::assertSame('Refusing to delete non-empty directory without force: tree', $exception->getMessage());
        }

        self::assertTrue($this->filesystem->exists('tree/inner/file.txt'));
        self::assertTrue($this->filesystem->deleteRecursive('tree', force: true));
        self::assertFalse($this->filesystem->exists('tree'));
    }

    public function testDeleteRecursiveRemovesNestedTrees(): void
    {
        $this->filesystem->write('tree/a/b/c.txt', '1');
        $this->filesystem->write('tree/a/d.txt', '2');

        self::assertTrue($this->filesystem->deleteRecursive('tree', force: true));
        self::assertFalse($this->filesystem->exists('tree'));
    }

    public function testDeleteRecursiveUnlinksSymlinksWithoutFollowingThem(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Symbolic link setup differs on Windows.');
        }

        $outside = sys_get_temp_dir() . '/omega-fs-outside-' . bin2hex(random_bytes(4));
        mkdir($outside, 0700);
        file_put_contents($outside . '/keep.txt', 'keep');
        symlink($outside . '/keep.txt', $this->root . '/link.txt');
        symlink($outside, $this->root . '/dir-link');

        try {
            self::assertTrue($this->filesystem->deleteRecursive('link.txt'));
            self::assertTrue($this->filesystem->deleteRecursive('dir-link', force: true));
            self::assertFalse($this->filesystem->exists('link.txt'));
            self::assertSame('keep', file_get_contents($outside . '/keep.txt'));
        } finally {
            if (is_link($this->root . '/link.txt')) {
                unlink($this->root . '/link.txt');
            }
            if (is_link($this->root . '/dir-link')) {
                unlink($this->root . '/dir-link');
            }
            unlink($outside . '/keep.txt');
            rmdir($outside);
        }
    }

    public function testCreateDirectoryIsIdempotentAndStreamsCanAppend(): void
    {
        $this->filesystem->createDirectory('nested');
        $this->filesystem->createDirectory('nested');

        $this->filesystem->write('nested/value.txt', 'first');
        $stream = $this->filesystem->stream('nested/value.txt', 'ab');
        $stream->write('-second');
        $stream->close();

        self::assertSame('first-second', $this->filesystem->read('nested/value.txt'));
    }
}
