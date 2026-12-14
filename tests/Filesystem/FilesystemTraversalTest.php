<?php

declare(strict_types=1);

namespace Tests\Filesystem;

use Generator;
use InvalidArgumentException;
use Omegaalfa\Utils\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use SplFileInfo;
use Throwable;

final class FilesystemTraversalTest extends TestCase
{
    private string $base;
    private Filesystem $filesystem;

    /** @var list<string> */
    private const array ALL_FILES = ['.hidden', '0', 'a.txt', 'folder/c.txt', 'folder/deep/b.log', 'z.log'];

    protected function setUp(): void
    {
        $this->base = sys_get_temp_dir() . '/omega-traversal-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($this->base, 0700));
        $this->filesystem = new Filesystem($this->base . '/root');
        foreach (self::ALL_FILES as $path) {
            $this->filesystem->write($path, 'payload');
        }
        $this->filesystem->createDirectory('empty');
    }

    protected function tearDown(): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->base, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $file) {
            assert($file instanceof SplFileInfo);
            $file->isDir() && !$file->isLink() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->base);
    }

    public function testFlatAndRecursiveTraversalMatchIndependentExpectedPaths(): void
    {
        $flat = iterator_to_array($this->filesystem->iterate());
        self::assertSame(range(0, count($flat) - 1), array_keys($flat));
        sort($flat, SORT_STRING);
        self::assertSame(['.hidden', '0', 'a.txt', 'z.log'], $flat);
        self::assertSame(['.hidden', '0', 'a.txt', 'z.log'], $this->filesystem->files());

        $recursive = iterator_to_array($this->filesystem->iterate(recursive: true));
        self::assertSame(range(0, count($recursive) - 1), array_keys($recursive));
        sort($recursive, SORT_STRING);
        self::assertSame(self::ALL_FILES, $recursive);
        self::assertSame(self::ALL_FILES, $this->filesystem->files(recursive: true));
        self::assertSame([], iterator_to_array($this->filesystem->iterate('empty')));
        self::assertSame(['folder/c.txt'], $this->filesystem->files('folder'));
    }

    public function testFindMatchesBasenamesAndRetainsSequentialKeysAfterFiltering(): void
    {
        $filter = static fn (SplFileInfo $file): bool => $file->getSize() > 0;
        $paths = iterator_to_array($this->filesystem->findIterator('*.log', [$filter]));
        self::assertSame([0, 1], array_keys($paths));
        sort($paths, SORT_STRING);
        self::assertSame(['folder/deep/b.log', 'z.log'], $paths);
        self::assertSame(['folder/deep/b.log', 'z.log'], $this->filesystem->find('*.log', [$filter]));
        self::assertSame([], iterator_to_array($this->filesystem->findIterator('folder/*.txt')));
        self::assertSame([], iterator_to_array($this->filesystem->findIterator('missing*')));
    }

    public function testFiltersRunIncrementallyInOrderBeforeYield(): void
    {
        $recorder = new class () {
            /** @var list<string> */
            public array $events = [];

            /** @return list<string> */
            public function events(): array
            {
                return $this->events;
            }
        };
        $generator = $this->filesystem->findIterator('*', [
            'first' => static function (SplFileInfo $file) use ($recorder): bool {
                $recorder->events[] = 'first:' . $file->getFilename();
                return true;
            },
            'second' => static function (SplFileInfo $file) use ($recorder): int {
                $recorder->events[] = 'second:' . $file->getFilename();
                return 1;
            },
        ]);
        self::assertSame([], $recorder->events());
        $generator->rewind();
        self::assertTrue($generator->valid());
        $name = basename($generator->current());
        self::assertSame(['first:' . $name, 'second:' . $name], $recorder->events());
        unset($generator);
        self::assertCount(2, $recorder->events());
    }

    public function testRejectedCandidatesDoNotReachLaterFilters(): void
    {
        $laterCalls = 0;
        $filters = [
            static fn (SplFileInfo $file): bool => false,
            static function (SplFileInfo $file) use (&$laterCalls): bool {
                $laterCalls++;
                return true;
            },
        ];
        self::assertSame([], iterator_to_array($this->filesystem->findIterator('*', $filters)));
        self::assertSame([], $this->filesystem->find('*', $filters));
        self::assertSame(0, $laterCalls);
    }

    /** @return iterable<string, array{string, string, list<mixed>, class-string<Throwable>, string}> */
    public static function invalidInputs(): iterable
    {
        yield 'missing directory' => ['iterate', 'files', ['missing'], RuntimeException::class, 'Path does not exist inside filesystem root: missing'];
        yield 'traversal' => ['iterate', 'files', ['../outside'], InvalidArgumentException::class, 'Parent directory traversal is not allowed.'];
        yield 'file instead of directory' => ['iterate', 'files', ['a.txt'], RuntimeException::class, 'Path is not a directory: a.txt'];
        yield 'empty pattern' => ['findIterator', 'find', [''], InvalidArgumentException::class, 'Filesystem pattern cannot be empty or contain NUL bytes.'];
        yield 'NUL pattern' => ['findIterator', 'find', ["bad\0pattern"], InvalidArgumentException::class, 'Filesystem pattern cannot be empty or contain NUL bytes.'];
        yield 'invalid filter' => ['findIterator', 'find', ['*', ['not-a-callable']], InvalidArgumentException::class, 'Filesystem filters must be callable.'];
    }

    /** @param list<mixed> $arguments
     * @param class-string<Throwable> $exception
     */
    #[DataProvider('invalidInputs')]
    public function testLazyValidationIsDeferredAndMaterializedErrorsStayImmediate(
        string $lazy,
        string $materialized,
        array $arguments,
        string $exception,
        string $message,
    ): void {
        $generator = $this->filesystem->$lazy(...$arguments);
        self::assertInstanceOf(Generator::class, $generator);
        $caught = null;
        try {
            $generator->rewind();
        } catch (Throwable $error) {
            $caught = $error;
        }
        self::assertInstanceOf(Throwable::class, $caught);
        self::assertSame($exception, $caught::class);
        self::assertSame($message, $caught->getMessage());

        $caught = null;
        try {
            $this->filesystem->$materialized(...$arguments);
        } catch (Throwable $error) {
            $caught = $error;
        }
        self::assertInstanceOf(Throwable::class, $caught);
        self::assertSame($exception, $caught::class);
        self::assertSame($message, $caught->getMessage());
    }

    public function testFilesystemIsObservedWhenIterationStarts(): void
    {
        $generator = $this->filesystem->iterate('created-later');
        $this->filesystem->write('created-later/file.txt', 'new');
        self::assertSame(['created-later/file.txt'], iterator_to_array($generator));
    }

    public function testExternalBrokenAndCyclicLinksAreExcludedBeforeFilters(): void
    {
        $this->requireSymlinks();
        self::assertTrue(mkdir($this->base . '/outside', 0700));
        self::assertNotFalse(file_put_contents($this->base . '/outside/secret.txt', 'synthetic'));
        self::assertTrue(symlink($this->base . '/outside/secret.txt', $this->base . '/root/external'));
        self::assertTrue(symlink('external', $this->base . '/root/chained'));
        self::assertTrue(symlink('missing', $this->base . '/root/broken'));
        self::assertTrue(symlink($this->base . '/outside', $this->base . '/root/outside-directory'));
        self::assertTrue(symlink('.', $this->base . '/root/cycle'));
        self::assertTrue(symlink('a.txt', $this->base . '/root/internal'));
        $expected = ['.hidden', '0', 'a.txt', 'folder/c.txt', 'folder/deep/b.log', 'internal', 'z.log'];
        $seen = [];
        $paths = iterator_to_array($this->filesystem->findIterator('*', [static function (SplFileInfo $file) use (&$seen): bool {
            $seen[] = $file->getFilename();
            return true;
        }]));
        sort($paths, SORT_STRING);
        self::assertSame($expected, $paths);
        self::assertNotContains('external', $seen);
        self::assertNotContains('chained', $seen);
        self::assertNotContains('broken', $seen);
        $paths = iterator_to_array($this->filesystem->iterate(recursive: true));
        sort($paths, SORT_STRING);
        self::assertSame($expected, $paths);
        self::assertTrue(symlink('folder', $this->base . '/root/folder-alias'));
        $aliasPaths = iterator_to_array($this->filesystem->iterate('folder-alias', recursive: true));
        sort($aliasPaths, SORT_STRING);
        self::assertSame(['folder/c.txt', 'folder/deep/b.log'], $aliasPaths);
    }

    public function testReplacedPendingFilesAreRecheckedBeforeYieldAndCallbacks(): void
    {
        $this->requireSymlinks();
        self::assertNotFalse(file_put_contents($this->base . '/outside.txt', 'synthetic'));
        $calls = 0;
        $generator = $this->filesystem->findIterator('*', [static function (SplFileInfo $file) use (&$calls): bool {
            $calls++;
            return true;
        }]);
        $generator->rewind();
        $first = $generator->current();
        foreach (self::ALL_FILES as $path) {
            if ($path !== $first) {
                self::assertTrue(unlink($this->base . '/root/' . $path));
                self::assertTrue(symlink($this->base . '/outside.txt', $this->base . '/root/' . $path));
            }
        }
        clearstatcache(true);
        $generator->next();
        self::assertFalse($generator->valid());
        self::assertSame(1, $calls);
        self::assertSame('synthetic', file_get_contents($this->base . '/outside.txt'));
    }

    public function testRootReplacementBeforeFirstAdvanceCannotExposeOutsideFiles(): void
    {
        $this->requireSymlinks();
        self::assertTrue(mkdir($this->base . '/outside', 0700));
        self::assertNotFalse(file_put_contents($this->base . '/outside/secret.txt', 'synthetic'));
        foreach (['iterate', 'findIterator'] as $method) {
            $generator = $method === 'iterate'
                ? $this->filesystem->iterate(recursive: true)
                : $this->filesystem->findIterator('*');
            self::assertTrue(rename($this->base . '/root', $this->base . '/saved'));
            self::assertTrue(symlink($this->base . '/outside', $this->base . '/root'));
            try {
                $caught = null;
                try {
                    $generator->rewind();
                } catch (RuntimeException $error) {
                    $caught = $error;
                }
                self::assertInstanceOf(RuntimeException::class, $caught);
                self::assertSame('synthetic', file_get_contents($this->base . '/outside/secret.txt'));
            } finally {
                unlink($this->base . '/root');
                rename($this->base . '/saved', $this->base . '/root');
            }
        }
    }

    public function testUnreadableSubdirectoriesPropagateNativeExceptions(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Requires POSIX directory permissions.');
        }
        $blocked = $this->base . '/root/blocked';
        $this->filesystem->write('blocked/file.txt', 'payload');
        self::assertTrue(chmod($blocked, 0000));
        try {
            if (is_readable($blocked)) {
                self::markTestSkipped('Current user can bypass directory permissions.');
            }
            foreach (['lazy', 'materialized'] as $mode) {
                $caught = null;
                try {
                    $mode === 'lazy'
                        ? iterator_to_array($this->filesystem->iterate(recursive: true))
                        : $this->filesystem->files(recursive: true);
                } catch (\UnexpectedValueException $error) {
                    $caught = $error;
                }
                self::assertInstanceOf(\UnexpectedValueException::class, $caught);
            }
        } finally {
            chmod($blocked, 0700);
        }
    }

    public function testRetainedGeneratorHoldsResourcesUntilItsLastReferenceIsReleased(): void
    {
        $this->requireDescriptorInspection();
        self::assertSame(0, $this->openDirectoryHandles());
        $generator = $this->filesystem->iterate();
        self::assertSame(0, $this->openDirectoryHandles());
        foreach ($generator as $path) {
            break;
        }
        self::assertGreaterThan(0, $this->openDirectoryHandles());
        $retained = $generator;
        unset($generator);
        self::assertGreaterThan(0, $this->openDirectoryHandles());
        unset($retained);
        self::assertSame(0, $this->openDirectoryHandles());
    }

    public function testExhaustionAndFilterExceptionReleaseResourcesEvenWithRetainedGenerator(): void
    {
        $this->requireDescriptorInspection();
        $generator = $this->filesystem->iterate(recursive: true);
        self::assertCount(6, iterator_to_array($generator));
        self::assertSame(0, $this->openDirectoryHandles());
        self::assertFalse($generator->valid());
        $expected = new RuntimeException('synthetic filter failure');
        $generator = $this->filesystem->findIterator('*', [static fn (SplFileInfo $file): never => throw $expected]);
        $caught = null;
        try {
            $generator->rewind();
        } catch (RuntimeException $error) {
            $caught = $error;
        }
        self::assertSame($expected, $caught);
        self::assertFalse($generator->valid());
        self::assertSame(0, $this->openDirectoryHandles());
    }

    public function testConsumerExceptionAllowsFinallyToReleaseResources(): void
    {
        $this->requireDescriptorInspection();
        $generator = $this->filesystem->iterate();
        $expected = new RuntimeException('synthetic consumer failure');
        $caught = null;
        try {
            foreach ($generator as $path) {
                throw $expected;
            }
        } catch (RuntimeException $error) {
            $caught = $error;
        } finally {
            unset($generator);
        }
        self::assertSame($expected, $caught);
        self::assertSame(0, $this->openDirectoryHandles());
    }

    private function requireSymlinks(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Symlink setup requires POSIX.');
        }
    }

    private function requireDescriptorInspection(): void
    {
        if (PHP_OS_FAMILY !== 'Linux' || !is_dir('/proc/self/fd')) {
            self::markTestSkipped('Directory descriptor inspection requires Linux procfs.');
        }
    }

    /** @phpstan-impure Reads live process descriptors. */
    private function openDirectoryHandles(): int
    {
        $count = 0;
        foreach (glob('/proc/self/fd/*') ?: [] as $descriptor) {
            $path = @readlink($descriptor);
            if (is_string($path) && ($path === $this->base . '/root' || str_starts_with($path, $this->base . '/root/'))) {
                $count++;
            }
        }
        return $count;
    }
}
