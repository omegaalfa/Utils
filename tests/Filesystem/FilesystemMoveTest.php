<?php

declare(strict_types=1);

namespace Tests\Filesystem;

use Omegaalfa\Utils\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class RenameFaults
{
    /** @var list<bool> */
    public static array $plan = [];
}

final class FilesystemMoveTest extends TestCase
{
    /** @return iterable<string, array{list<bool>, string, string|null}> */
    public static function renameFailures(): iterable
    {
        yield 'fallback succeeds' => [[false, true, true], 'new', null];
        yield 'rollback restores destination' => [[false, true, false, true], 'old', 'destination restored'];
        yield 'rollback fails and retains backup' => [[false, true, false, false], 'backup', 'rollback also failed'];
        yield 'backup cannot be created' => [[false, false], 'old', 'Unable to preserve destination'];
    }

    /** @param list<bool> $plan */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    #[DataProvider('renameFailures')]
    public function testMoveFailurePreservesRecoverableData(array $plan, string $state, ?string $message): void
    {
        require __DIR__ . '/fixtures/rename.php';
        RenameFaults::$plan = $plan;
        $root = sys_get_temp_dir() . '/omega-move-' . bin2hex(random_bytes(8));
        $filesystem = new Filesystem($root);
        $filesystem->write('source.txt', 'new', 0600, atomic: false);
        $filesystem->write('target.txt', 'old', 0640, atomic: false);
        try {
            $exception = null;
            try {
                $filesystem->move('source.txt', 'target.txt', overwrite: true);
            } catch (RuntimeException $caught) {
                $exception = $caught;
            }
            if ($message === null) {
                self::assertNull($exception);
                self::assertFalse($filesystem->exists('source.txt'));
            } else {
                self::assertInstanceOf(RuntimeException::class, $exception);
                self::assertStringContainsString($message, $exception->getMessage());
                self::assertSame('new', $filesystem->read('source.txt'));
            }
            $backups = glob($root . '/.omega-move-*') ?: [];
            if ($state === 'backup') {
                self::assertFalse($filesystem->exists('target.txt'));
                self::assertCount(1, $backups);
                self::assertSame('old', file_get_contents($backups[0]));
            } else {
                self::assertSame($state, $filesystem->read('target.txt'));
                self::assertSame([], $backups);
            }
            self::assertSame([], RenameFaults::$plan);
        } finally {
            foreach (new \FilesystemIterator($root, \FilesystemIterator::SKIP_DOTS) as $file) {
                assert($file instanceof \SplFileInfo);
                unlink($file->getPathname());
            }
            rmdir($root);
        }
    }
}
