<?php

declare(strict_types=1);

namespace Tests\Filesystem;

use Omegaalfa\Utils\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class FilesystemSecurityTest extends TestCase
{
    private string $base;
    private Filesystem $filesystem;

    protected function setUp(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('These fixtures require POSIX symlinks and permission bits.');
        }
        $this->base = sys_get_temp_dir() . '/omega-fs-security-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($this->base, 0700));
        self::assertTrue(mkdir($this->base . '/outside', 0700));
        $this->filesystem = new Filesystem($this->base . '/root');
        self::assertNotFalse(file_put_contents($this->base . '/outside/keep.txt', 'outside'));
        self::assertTrue(symlink($this->base . '/outside', $this->base . '/root/escape'));
        self::assertTrue(symlink('escape', $this->base . '/root/chain'));
        self::assertTrue(symlink($this->base . '/outside/keep.txt', $this->base . '/root/final.txt'));
        $this->filesystem->write('source.txt', 'inside', 0600);
    }

    protected function tearDown(): void
    {
        if (!isset($this->base)) {
            return;
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->base, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $file) {
            assert($file instanceof \SplFileInfo);
            $file->isDir() && !$file->isLink() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->base);
    }

    /** @return iterable<string, array{string, string}> */
    public static function outsideOperations(): iterable
    {
        foreach (['escape', 'chain', 'final'] as $alias) {
            foreach (['exists', 'delete', 'deleteRecursive', 'read', 'size', 'lastModified', 'permissions',
                'changePermissions', 'createDirectory', 'files', 'copySource', 'moveSource', 'copyDestination',
                'moveDestination', 'copyMissingDestination', 'moveMissingDestination', 'write', 'writeDirect',
                'streamRead', 'streamWrite', 'existsMissing', 'deleteMissing', 'deleteRecursiveMissing'] as $operation) {
                if ($alias === 'final' && in_array($operation, ['exists', 'delete', 'deleteRecursive',
                    'existsMissing', 'deleteMissing', 'deleteRecursiveMissing',
                    'copyMissingDestination', 'moveMissingDestination'], true)) {
                    continue;
                }
                yield $alias . '-' . $operation => [$alias, $operation];
            }
        }
    }

    #[DataProvider('outsideOperations')]
    public function testRejectsIntermediateSymlinkEscapes(string $alias, string $operation): void
    {
        $path = $alias === 'final' ? 'final.txt' : $alias . '/keep.txt';
        $directory = $alias === 'final' ? 'final.txt' : $alias;
        $error = null;
        try {
            match ($operation) {
                'exists' => $this->filesystem->exists($path),
                'delete' => $this->filesystem->delete($path),
                'deleteRecursive' => $this->filesystem->deleteRecursive($path, force: true),
                'read' => $this->filesystem->read($path),
                'size' => $this->filesystem->size($path),
                'lastModified' => $this->filesystem->lastModified($path),
                'permissions' => $this->filesystem->permissions($path),
                'changePermissions' => $this->filesystem->changePermissions($path, 0600),
                'createDirectory' => $this->filesystem->createDirectory($directory),
                'files' => $this->filesystem->files($directory, recursive: true),
                'copySource' => $this->filesystem->copy($path, 'result.txt'),
                'moveSource' => $this->filesystem->move($path, 'result.txt'),
                'copyDestination' => $this->filesystem->copy('source.txt', $path, overwrite: true),
                'moveDestination' => $this->filesystem->move('source.txt', $path, overwrite: true),
                'copyMissingDestination' => $this->filesystem->copy('source.txt', $path . '.new'),
                'moveMissingDestination' => $this->filesystem->move('source.txt', $path . '.new'),
                'write' => $this->filesystem->write($path, 'overwrite'),
                'writeDirect' => $this->filesystem->write($path, 'overwrite', atomic: false),
                'streamRead' => $this->filesystem->stream($path),
                'streamWrite' => $this->filesystem->stream($path, 'wb'),
                'existsMissing' => $this->filesystem->exists($path . '.new'),
                'deleteMissing' => $this->filesystem->delete($path . '.new'),
                'deleteRecursiveMissing' => $this->filesystem->deleteRecursive($path . '.new'),
                default => throw new \LogicException('Unknown test operation.'),
            };
        } catch (RuntimeException $caught) {
            $error = $caught;
        }
        self::assertInstanceOf(RuntimeException::class, $error);
        self::assertSame('outside', file_get_contents($this->base . '/outside/keep.txt'));
        self::assertFileDoesNotExist($this->base . '/outside/keep.txt.new');
        self::assertSame('inside', $this->filesystem->read('source.txt'));
    }

    public function testUnlinksFinalExternalAndBrokenLinksWithoutFollowingThem(): void
    {
        foreach (['file' => $this->base . '/outside/keep.txt', 'directory' => $this->base . '/outside',
            'broken' => $this->base . '/outside/missing', 'chain' => 'escape'] as $name => $target) {
            self::assertTrue(symlink($target, $this->base . '/root/remove-' . $name));
            self::assertTrue($this->filesystem->exists('remove-' . $name));
            $this->filesystem->delete('remove-' . $name);
            self::assertFalse($this->filesystem->exists('remove-' . $name));
            self::assertTrue(symlink($target, $this->base . '/root/remove-' . $name));
            self::assertTrue($this->filesystem->deleteRecursive('remove-' . $name, force: true));
        }
        self::assertSame('outside', file_get_contents($this->base . '/outside/keep.txt'));
    }

    public function testListingsAndFiltersDoNotFollowExternalFileLinks(): void
    {
        self::assertTrue(symlink($this->base . '/outside/keep.txt', $this->base . '/root/external.txt'));
        self::assertTrue(symlink('external.txt', $this->base . '/root/external-chain.txt'));
        self::assertTrue(symlink('missing', $this->base . '/root/broken.txt'));
        self::assertTrue(symlink('source.txt', $this->base . '/root/inside.txt'));
        $expected = ['inside.txt', 'source.txt'];
        self::assertSame($expected, $this->filesystem->files());
        self::assertSame($expected, $this->filesystem->files('.', recursive: true));
        $seen = [];
        self::assertSame($expected, $this->filesystem->find('*.txt', [static function (\SplFileInfo $file) use (&$seen): bool {
            $seen[] = $file->getFilename();
            return true;
        }]));
        sort($seen);
        self::assertSame($expected, $seen);
    }

    public function testBrokenIntermediateLinkIsRejectedButNormalMissingPathIsAllowed(): void
    {
        self::assertTrue(symlink($this->base . '/outside/missing', $this->base . '/root/broken'));
        foreach (['exists', 'delete', 'deleteRecursive'] as $method) {
            $error = null;
            try {
                $this->filesystem->$method('broken/file.txt');
            } catch (RuntimeException $caught) {
                $error = $caught;
            }
            self::assertInstanceOf(RuntimeException::class, $error);
        }
        self::assertFalse($this->filesystem->exists('missing/deep/file.txt'));
        $this->filesystem->delete('missing/deep/file.txt');
        self::assertFalse($this->filesystem->deleteRecursive('missing/deep/file.txt'));
    }

    public function testRecursiveDeletionDoesNotFollowNestedExternalLinks(): void
    {
        $this->filesystem->write('tree/nested/file.txt', 'local');
        self::assertTrue(symlink($this->base . '/outside', $this->base . '/root/tree/nested/external'));
        self::assertTrue(symlink($this->base . '/outside/keep.txt', $this->base . '/root/tree/file-link'));
        self::assertTrue($this->filesystem->deleteRecursive('tree', force: true));
        self::assertFalse($this->filesystem->exists('tree'));
        self::assertSame('outside', file_get_contents($this->base . '/outside/keep.txt'));
    }

    public function testInRootIntermediateChainAllowsNewDestinationsAndDeletion(): void
    {
        $this->filesystem->createDirectory('real');
        self::assertTrue(symlink('real', $this->base . '/root/local'));
        self::assertTrue(symlink('local', $this->base . '/root/local-chain'));
        $this->filesystem->copy('source.txt', 'local-chain/deep/copied.txt');
        $this->filesystem->move('source.txt', 'local-chain/moved.txt');
        self::assertSame('inside', $this->filesystem->read('real/deep/copied.txt'));
        self::assertSame('inside', $this->filesystem->read('real/moved.txt'));
        $this->filesystem->delete('local-chain/deep/copied.txt');
        self::assertTrue($this->filesystem->deleteRecursive('local-chain/deep', force: true));
        self::assertFalse($this->filesystem->exists('real/deep'));
    }

    public function testCopyAndMoveRejectBrokenDestinationLinksWithoutRemovingSource(): void
    {
        self::assertTrue(symlink($this->base . '/outside/missing', $this->base . '/root/broken-target'));
        foreach (['copy', 'move'] as $method) {
            $exception = null;
            try {
                $this->filesystem->$method('source.txt', 'broken-target', overwrite: true);
            } catch (RuntimeException $caught) {
                $exception = $caught;
            }
            self::assertInstanceOf(RuntimeException::class, $exception);
            self::assertTrue(is_link($this->base . '/root/broken-target'));
            self::assertSame('inside', $this->filesystem->read('source.txt'));
            self::assertFileDoesNotExist($this->base . '/outside/missing');
        }
    }

    public function testCopyOverwritePreservesPermissionsAndInRootLinkTargets(): void
    {
        $this->filesystem->write('target.txt', 'old', 0644);
        self::assertTrue(symlink('target.txt', $this->base . '/root/alias.txt'));
        $this->filesystem->copy('source.txt', 'alias.txt', overwrite: true);
        clearstatcache();
        self::assertSame(0600, $this->filesystem->permissions('target.txt'));
        self::assertSame('inside', $this->filesystem->read('target.txt'));
        self::assertTrue(is_link($this->base . '/root/alias.txt'));
        self::assertSame(0600, $this->filesystem->permissions('source.txt'));
    }
}
