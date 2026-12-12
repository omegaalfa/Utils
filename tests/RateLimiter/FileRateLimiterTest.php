<?php

declare(strict_types=1);

namespace Tests\RateLimiter;

use InvalidArgumentException;
use Omegaalfa\Utils\RateLimiter\FileRateLimiter;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

final class FileRateLimiterTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/omega-rl-' . bin2hex(random_bytes(8));
    }

    protected function tearDown(): void
    {
        if (!is_dir($this->directory)) {
            return;
        }

        foreach (glob($this->directory . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->directory);
    }

    public function testAllowsUpToTheLimitThenRejects(): void
    {
        $limiter = new FileRateLimiter($this->directory, maxAttempts: 3, decaySeconds: 60);

        self::assertTrue($limiter->attempt('api:1'));
        self::assertTrue($limiter->attempt('api:1'));
        self::assertTrue($limiter->attempt('api:1'));
        self::assertFalse($limiter->attempt('api:1'));
        self::assertFalse($limiter->attempt('api:1'));

        self::assertSame(0, $limiter->remaining('api:1'));
    }

    /** @return iterable<string, array{string}> */
    public static function nonCreatingOperations(): iterable
    {
        yield 'remaining' => ['remaining'];
        yield 'reset' => ['reset'];
    }

    #[DataProvider('nonCreatingOperations')]
    public function testUnknownKeyDoesNotCreateStorage(string $method): void
    {
        $limiter = new FileRateLimiter($this->directory, maxAttempts: 3);
        self::assertSame($method === 'remaining' ? 3 : null, $limiter->$method('unknown'));
        self::assertSame([], glob($this->directory . '/*'));
        self::assertTrue($limiter->attempt('unknown'));
        self::assertSame(2, $limiter->remaining('unknown'));
    }

    #[DataProvider('nonCreatingOperations')]
    public function testNonCreatingOperationsRejectCorruptedJsonWithoutRewritingIt(string $method): void
    {
        $limiter = new FileRateLimiter($this->directory);
        $path = $this->directory . '/' . hash('sha256', 'corrupted') . '.json';
        self::assertNotFalse(file_put_contents($path, '{invalid-json'));
        $exception = null;
        try {
            $limiter->$method('corrupted');
        } catch (RuntimeException $caught) {
            $exception = $caught;
        }
        self::assertInstanceOf(RuntimeException::class, $exception);
        self::assertInstanceOf(\JsonException::class, $exception->getPrevious());
        self::assertSame('{invalid-json', file_get_contents($path));
    }

    #[DataProvider('nonCreatingOperations')]
    public function testNonCreatingOperationsStillValidateUnknownKeys(string $method): void
    {
        $limiter = new FileRateLimiter($this->directory);
        $this->expectException(InvalidArgumentException::class);
        $limiter->$method("invalid\0key");
    }

    public function testExistingStorageIsPrunedAndResetWithoutReplacingItsInode(): void
    {
        $limiter = new FileRateLimiter($this->directory, maxAttempts: 3);
        $path = $this->directory . '/' . hash('sha256', 'existing') . '.json';
        $current = microtime(true);
        self::assertNotFalse(file_put_contents($path, json_encode([$current - 3600, $current], JSON_THROW_ON_ERROR)));
        $before = stat($path);
        self::assertIsArray($before);
        self::assertSame(2, $limiter->remaining('existing'));
        self::assertSame(json_encode([$current], JSON_THROW_ON_ERROR), file_get_contents($path));
        $limiter->reset('existing');
        self::assertSame('[]', file_get_contents($path));
        clearstatcache(true, $path);
        $after = stat($path);
        self::assertIsArray($after);
        self::assertSame($before['ino'], $after['ino']);
    }

    public function testRejectsDirectoryThatCannotBeCreated(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to create rate limiter directory');
        new FileRateLimiter('/dev/null/omega-rate-limit-child');
    }

    public function testDefaultAttemptLimitIsSixty(): void
    {
        $limiter = new FileRateLimiter($this->directory);

        for ($attempt = 0; $attempt < 60; $attempt++) {
            self::assertTrue($limiter->attempt('default-limit'));
        }

        self::assertFalse($limiter->attempt('default-limit'));
        self::assertSame(0, $limiter->remaining('default-limit'));
    }

    public function testDefaultWindowKeepsAnAttemptYoungerThanSixtySeconds(): void
    {
        $limiter = new FileRateLimiter($this->directory);
        $path = $this->directory . '/' . hash('sha256', 'default-window') . '.json';
        self::assertTrue(file_put_contents(
            $path,
            json_encode([microtime(true) - 59.5], JSON_THROW_ON_ERROR),
        ) > 0);

        self::assertSame(59, $limiter->remaining('default-window'));
    }

    public function testKeysAreIsolated(): void
    {
        $limiter = new FileRateLimiter($this->directory, maxAttempts: 1, decaySeconds: 60);

        self::assertTrue($limiter->attempt('first'));
        self::assertFalse($limiter->attempt('first'));
        self::assertTrue($limiter->attempt('second'));
    }

    public function testCallbackRunsOnlyWhenAllowed(): void
    {
        $limiter = new FileRateLimiter($this->directory, maxAttempts: 1, decaySeconds: 60);
        $calls = 0;

        self::assertTrue($limiter->attempt('api:1', function () use (&$calls): void {
            $calls++;
        }));
        self::assertFalse($limiter->attempt('api:1', function () use (&$calls): void {
            $calls++;
        }));

        self::assertSame(1, $calls);
    }

    public function testResetClearsTheWindow(): void
    {
        $limiter = new FileRateLimiter($this->directory, maxAttempts: 1, decaySeconds: 60);

        self::assertTrue($limiter->attempt('api:1'));
        self::assertFalse($limiter->attempt('api:1'));

        $limiter->reset('api:1');

        self::assertTrue($limiter->attempt('api:1'));
        self::assertSame(0, $limiter->remaining('api:1'));
    }

    public function testRemainingReflectsAvailableBudget(): void
    {
        $limiter = new FileRateLimiter($this->directory, maxAttempts: 5, decaySeconds: 60);

        self::assertSame(5, $limiter->remaining('api:1'));
        self::assertTrue($limiter->attempt('api:1'));
        self::assertSame(4, $limiter->remaining('api:1'));
    }

    public function testTooManyAttemptsUsesCustomLimitsReadOnly(): void
    {
        $limiter = new FileRateLimiter($this->directory, maxAttempts: 10, decaySeconds: 60);

        self::assertFalse($limiter->tooManyAttempts('api:1', 2, 60));
        self::assertTrue($limiter->attempt('api:1'));
        self::assertTrue($limiter->attempt('api:1'));
        self::assertTrue($limiter->tooManyAttempts('api:1', 2, 60));

        // The read-only check must not have consumed budget from the instance window.
        self::assertSame(8, $limiter->remaining('api:1'));
    }

    public function testReadOnlyCheckDoesNotCreateStorageForUnknownKey(): void
    {
        $limiter = new FileRateLimiter($this->directory);

        self::assertFalse($limiter->tooManyAttempts('unknown', 1, 60));
        self::assertSame([], glob($this->directory . '/*'));
    }

    public function testReadOnlyCheckRejectsCorruptedExistingStorage(): void
    {
        $limiter = new FileRateLimiter($this->directory);
        $path = $this->directory . '/' . hash('sha256', 'corrupted-read') . '.json';
        self::assertNotFalse(file_put_contents($path, '{invalid'));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to decode rate limiter file');
        $limiter->tooManyAttempts('corrupted-read', 1, 60);
    }

    public function testConcurrentAttemptsRespectTheConfiguredLimit(): void
    {
        if (!function_exists('pcntl_fork')) {
            self::markTestSkipped('Process forking is unavailable.');
        }

        $limiter = new FileRateLimiter($this->directory, maxAttempts: 3, decaySeconds: 60);
        $resultDirectory = $this->directory . '/results';
        self::assertTrue(mkdir($resultDirectory, 0700));
        $children = [];

        for ($index = 0; $index < 8; $index++) {
            $pid = pcntl_fork();
            if ($pid === 0) {
                $allowed = $limiter->attempt('concurrent');
                file_put_contents($resultDirectory . '/' . $index, $allowed ? '1' : '0');
                exit(0);
            }
            self::assertGreaterThan(0, $pid);
            $children[] = $pid;
        }

        foreach ($children as $pid) {
            $status = 0;
            pcntl_waitpid($pid, $status);
            self::assertIsInt($status);
            self::assertSame(0, pcntl_wexitstatus($status));
        }

        $allowed = 0;
        foreach (glob($resultDirectory . '/*') ?: [] as $file) {
            $allowed += (int) file_get_contents($file);
        }

        self::assertSame(3, $allowed);

        foreach (glob($resultDirectory . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($resultDirectory);
    }

    public function testExpiredAttemptsArePrunedFromTheWindow(): void
    {
        $limiter = new FileRateLimiter($this->directory, maxAttempts: 1, decaySeconds: 1);

        self::assertTrue($limiter->attempt('api:1'));
        self::assertFalse($limiter->attempt('api:1'));

        $path = $this->directory . '/' . hash('sha256', 'api:1') . '.json';
        file_put_contents($path, json_encode([microtime(true) - 30], JSON_THROW_ON_ERROR));

        self::assertTrue($limiter->attempt('api:1'));
    }

    public function testRejectsInvalidConfiguration(): void
    {
        foreach ([0, -1] as $maxAttempts) {
            try {
                new FileRateLimiter($this->directory, maxAttempts: $maxAttempts);
                self::fail('Invalid max attempts must be rejected.');
            } catch (InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }

        try {
            new FileRateLimiter($this->directory, decaySeconds: 0);
            self::fail('Invalid decay must be rejected.');
        } catch (InvalidArgumentException) {
            self::addToAssertionCount(1);
        }

        foreach (['', "bad\0dir"] as $directory) {
            try {
                new FileRateLimiter($directory);
                self::fail('Invalid directories must be rejected.');
            } catch (InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function testRejectsInvalidKeys(): void
    {
        $limiter = new FileRateLimiter($this->directory);

        foreach (['', "bad\0key"] as $key) {
            try {
                $limiter->attempt($key);
                self::fail('Invalid keys must be rejected.');
            } catch (InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function testTooManyAttemptsRejectsInvalidLimits(): void
    {
        $limiter = new FileRateLimiter($this->directory);

        try {
            $limiter->tooManyAttempts('api:1', 0, 60);
            self::fail('Invalid max attempts must be rejected.');
        } catch (InvalidArgumentException) {
            self::addToAssertionCount(1);
        }

        $this->expectException(InvalidArgumentException::class);
        $limiter->tooManyAttempts('api:1', 1, 0);
    }

    public function testCustomLimitOfOneIsValid(): void
    {
        $limiter = new FileRateLimiter($this->directory);

        self::assertFalse($limiter->tooManyAttempts('single-limit', 1, 60));
        self::assertTrue($limiter->attempt('single-limit'));
        self::assertTrue($limiter->tooManyAttempts('single-limit', 1, 60));
    }

    public function testRejectsCorruptedStorageInsteadOfResettingTheLimit(): void
    {
        $limiter = new FileRateLimiter($this->directory);
        $path = $this->directory . '/' . hash('sha256', 'api:1') . '.json';
        $limiter->attempt('api:1');
        file_put_contents($path, '{not-json');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Unable to decode rate limiter file');
        $limiter->attempt('api:1');
    }

    public function testIgnoresNonTimestampValuesInReadableStorage(): void
    {
        $limiter = new FileRateLimiter($this->directory, maxAttempts: 2);
        $path = $this->directory . '/' . hash('sha256', 'api:1') . '.json';
        file_put_contents($path, json_encode([null, 'invalid', microtime(true)], JSON_THROW_ON_ERROR));

        self::assertTrue($limiter->attempt('api:1'));
        self::assertFalse($limiter->attempt('api:1'));
    }

    public function testRejectsSymbolicLinkStorageDirectory(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Symbolic link setup differs on Windows.');
        }

        $target = $this->directory . '-target';
        $link = $this->directory . '-link';
        self::assertTrue(mkdir($target, 0700));
        self::assertTrue(symlink($target, $link));

        try {
            $this->expectException(InvalidArgumentException::class);
            new FileRateLimiter($link);
        } finally {
            unlink($link);
            rmdir($target);
        }
    }

    public function testReportsWhenAKeyCannotOpenItsStorageFile(): void
    {
        $limiter = new FileRateLimiter($this->directory);
        $path = $this->directory . '/' . hash('sha256', 'blocked') . '.json';
        self::assertTrue(mkdir($path, 0700));

        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('Unable to open rate limiter file');
            $limiter->attempt('blocked');
        } finally {
            rmdir($path);
        }
    }
}
