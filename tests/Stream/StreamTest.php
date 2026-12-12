<?php

declare(strict_types=1);

namespace Tests\Stream;

use InvalidArgumentException;
use Omegaalfa\Utils\Stream\Stream;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class PartialWriteStreamWrapper
{
    /** @var resource|null */
    public $context;

    public static string $written = '';

    public static int $writeCalls = 0;

    public static bool $stopAfterPartialWrite = false;

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        return true;
    }

    public function stream_write(string $data): int
    {
        self::$writeCalls++;
        if (self::$stopAfterPartialWrite) {
            self::$stopAfterPartialWrite = false;
            return 0;
        }
        if (self::$writeCalls > 6) {
            return 0;
        }

        self::$stopAfterPartialWrite = true;
        $chunk = substr($data, 0, 2);
        self::$written .= $chunk;

        return strlen($chunk);
    }

    public function stream_eof(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function stream_stat(): array
    {
        return [];
    }
}

final class FailingReadStreamWrapper
{
    /** @var resource|null */
    public $context;

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        return true;
    }

    public function stream_read(int $count): false
    {
        return false;
    }

    public function stream_eof(): bool
    {
        return false;
    }

    /** @return array<string, mixed> */
    public function stream_stat(): array
    {
        return [];
    }
}

final class FailingWriteStreamWrapper
{
    /** @var resource|null */
    public $context;

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        return true;
    }

    public function stream_write(string $data): false
    {
        return false;
    }

    public function stream_eof(): bool
    {
        return false;
    }

    /** @return array<string, mixed> */
    public function stream_stat(): array
    {
        return [];
    }
}

final class BoundedPartialWriteStreamWrapper
{
    /** @var resource|null */
    public $context;

    public static int $calls = 0;

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        return true;
    }

    public function stream_write(string $data): int
    {
        self::$calls++;
        if (self::$calls > 8) {
            return -1;
        }

        return 1;
    }

    public function stream_eof(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function stream_stat(): array
    {
        return [];
    }
}

final class ZeroWriteStreamWrapper
{
    /** @var resource|null */
    public $context;
    public static int $calls = 0;

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        return true;
    }

    public function stream_write(string $data): int
    {
        self::$calls++;
        if (self::$calls > 4) {
            return -1;
        }

        return 0;
    }

    public function stream_eof(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function stream_stat(): array
    {
        return [];
    }
}

final class OneThenZeroWriteStreamWrapper
{
    /** @var resource|null */
    public $context;
    public static int $calls = 0;

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        return true;
    }

    public function stream_write(string $data): int
    {
        self::$calls++;
        return self::$calls === 1 ? 1 : 0;
    }

    public function stream_eof(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function stream_stat(): array
    {
        return [];
    }
}

final class EmptyReadStreamWrapper
{
    /** @var resource|null */
    public $context;

    public static int $readCalls = 0;

    private bool $eofOnEmpty = false;

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        self::$readCalls = 0;
        $this->eofOnEmpty = str_ends_with($path, '/eof');
        return true;
    }

    public function stream_read(int $count): string
    {
        self::$readCalls++;
        if (self::$readCalls > 3) {
            throw new RuntimeException('Read-call safety bound exceeded.');
        }
        return match (self::$readCalls) {
            1 => 'abc',
            2 => '',
            default => 'def',
        };
    }

    public function stream_eof(): bool
    {
        return self::$readCalls >= ($this->eofOnEmpty ? 2 : 3);
    }

    /** @return array<string, mixed> */
    public function stream_stat(): array
    {
        return [];
    }
}

final class StreamTest extends TestCase
{
    public function testDefaultTemporaryStreamCanBeWrittenAndRead(): void
    {
        $stream = new Stream();

        self::assertTrue($stream->isReadable());
        self::assertTrue($stream->isWritable());
        self::assertSame(11, $stream->write('Omega Utils'));
        self::assertSame(11, $stream->getSize());

        $stream->rewind();
        self::assertSame('Omega', $stream->read(5));
        self::assertSame(' Utils', $stream->getContents());
        self::assertTrue($stream->eof());
    }

    public function testReportsPositionAndZeroLengthReads(): void
    {
        $stream = new Stream();
        self::assertSame(0, $stream->tell());
        self::assertSame(0, $stream->getSize());
        self::assertSame('', $stream->read(0));

        $stream->write('data');
        self::assertSame(4, $stream->tell());
    }

    public function testStringConversionReadsFromBeginning(): void
    {
        $stream = $this->streamContaining('complete content');
        $stream->read(8);

        self::assertSame('complete content', (string) $stream);
        $stream->close();
        self::assertSame('', (string) $stream);

        $writeOnly = new Stream(fopen('php://output', 'wb'));
        self::assertSame('', (string) $writeOnly);
    }

    public function testWrapsAnExistingResourceWithoutCopyingIt(): void
    {
        $resource = fopen('php://memory', 'r+b');
        self::assertIsResource($resource);
        fwrite($resource, 'resource');

        $stream = new Stream($resource);
        self::assertSame($resource, $stream->getResource());
    }

    public function testDetachTransfersOwnershipWithoutClosingResource(): void
    {
        $stream = $this->streamContaining('detached');
        $resource = $stream->detach();

        self::assertIsResource($resource);
        rewind($resource);
        self::assertSame('detached', stream_get_contents($resource));
        fclose($resource);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('detached or closed');
        $stream->tell();
    }

    public function testCloseIsIdempotent(): void
    {
        $stream = new Stream();
        $stream->close();
        $stream->close();

        $this->expectException(RuntimeException::class);
        $stream->getResource();
    }

    public function testAttachReplacesAndClosesPreviousResource(): void
    {
        $first = fopen('php://memory', 'r+b');
        $second = fopen('php://temp', 'r+b');
        self::assertIsResource($first);
        self::assertIsResource($second);

        $stream = new Stream($first);
        $stream->attach($second);

        self::assertFalse(is_resource($first));
        self::assertSame($second, $stream->getResource());
    }

    public function testRejectsInvalidResourcesAndUnreadablePaths(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Stream(123);
    }

    public function testRejectsPathThatCannotBeOpened(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to open stream');
        new Stream('/directory-that-does-not-exist/file.txt', 'rb');
    }

    public function testReadValidatesLength(): void
    {
        $stream = new Stream();
        self::assertSame('', $stream->read(0));

        $this->expectException(InvalidArgumentException::class);
        $stream->read(-1);
    }

    public function testReadAndGetContentsReportUnderlyingReadFailures(): void
    {
        stream_wrapper_register('omega-failing-read', FailingReadStreamWrapper::class);
        try {
            $stream = new Stream('omega-failing-read://value', 'rb');

            try {
                $stream->read(1);
                self::fail('A failed fread must be reported.');
            } catch (RuntimeException $exception) {
                self::assertSame('Unable to read from the stream.', $exception->getMessage());
            }

            self::assertSame('', $stream->getContents());
        } finally {
            stream_wrapper_unregister('omega-failing-read');
        }
    }

    public function testEnforcesReadAndWriteModes(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'omega-stream-');
        self::assertNotFalse($path);

        try {
            file_put_contents($path, 'read only');
            $stream = new Stream($path, 'rb');
            self::assertTrue($stream->isReadable());
            self::assertFalse($stream->isWritable());
            self::assertSame('read only', $stream->getContents());

            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('not writable');
            $stream->write('no');
        } finally {
            unlink($path);
        }
    }

    public function testIteratesLinesWithoutClosingStream(): void
    {
        $stream = $this->streamContaining("first\nsecond\nthird");

        self::assertSame(["first\n", "second\n", 'third'], iterator_to_array($stream->lines()));
        self::assertSame(3, $stream->countLines());
    }

    public function testLinesCanContinueFromTheCurrentPositionAndMetadataCanBeSelected(): void
    {
        $stream = $this->streamContaining("first\nsecond\n");
        self::assertSame('f', $stream->read(1));

        self::assertSame(["irst\n", "second\n"], iterator_to_array($stream->lines(rewind: false)));
        self::assertSame('w+b', $stream->getMetadata('mode'));
        self::assertNull($stream->getMetadata('unknown'));
        self::assertIsArray($stream->getMetadata());
    }

    public function testParsesCsvLazily(): void
    {
        $stream = $this->streamContaining("name,active\nOmega,true\n");

        self::assertSame(
            [['name', 'active'], ['Omega', 'true']],
            iterator_to_array($stream->csvRows())
        );
    }

    public function testRejectsInvalidCsvControls(): void
    {
        $stream = new Stream();
        $this->expectException(InvalidArgumentException::class);

        iterator_to_array($stream->csvRows(separator: '::'));
    }

    public function testCsvRowsAcceptsAnEmptyEscapeAndRewindsByDefault(): void
    {
        $stream = $this->streamContaining("name,value\nOmega,one\n");
        $stream->read(3);

        self::assertSame(
            [['name', 'value'], ['Omega', 'one']],
            iterator_to_array($stream->csvRows(escape: '')),
        );
    }

    public function testCsvRowsCanContinueFromTheCurrentPosition(): void
    {
        $stream = $this->streamContaining("name,value\nOmega,one\n");
        $stream->read(strlen("name,value\n"));

        self::assertSame(
            [['Omega', 'one']],
            iterator_to_array($stream->csvRows(rewind: false)),
        );
    }

    public function testSeekRejectsNonSeekableStream(): void
    {
        $sockets = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        self::assertNotFalse($sockets);
        $stream = new Stream($sockets[0]);

        try {
            self::assertFalse($stream->isSeekable());
            $this->expectException(RuntimeException::class);
            $stream->rewind();
        } finally {
            fclose($sockets[1]);
        }
    }

    public function testReportsPositionAndWriteFailuresFromNativeStreams(): void
    {
        stream_wrapper_register('omega-failing-write', FailingWriteStreamWrapper::class);
        try {
            $stream = new Stream('omega-failing-write://value', 'w+b');
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Unable to write');
            $stream->write('payload');
        } finally {
            stream_wrapper_unregister('omega-failing-write');
        }
    }

    public function testCopyToTransfersBytesAndReportsCount(): void
    {
        self::assertTrue(stream_wrapper_register('omega-first-copy-guard', OneThenZeroWriteStreamWrapper::class));
        OneThenZeroWriteStreamWrapper::$calls = 0;
        try {
            $guardSource = $this->streamContaining('a');
            $guardTarget = new Stream('omega-first-copy-guard://destination', 'w+b');
            self::assertSame(1, $guardSource->copyTo($guardTarget, bufferSize: 1));
            $guardTarget->close();
        } finally {
            stream_wrapper_unregister('omega-first-copy-guard');
        }

        $source = $this->streamContaining('payload');
        $target = new Stream();

        self::assertSame(7, $source->copyTo($target));
        $target->rewind();
        self::assertSame('payload', $target->getContents());
    }

    public function testCopyToContinuesFromTheCurrentPosition(): void
    {
        $source = $this->streamContaining('abcdef');
        self::assertSame('abc', $source->read(3));
        $target = new Stream();

        self::assertSame(3, $source->copyTo($target, bufferSize: 2));
        $target->rewind();
        self::assertSame('def', $target->getContents());
    }

    public function testCopyToHonorsTheBufferSize(): void
    {
        $source = $this->streamContaining(str_repeat('x', 10));
        $target = new Stream();

        self::assertSame(10, $source->copyTo($target, bufferSize: 3));
    }

    public function testCopyToCompletesPartialDestinationWrites(): void
    {
        self::assertTrue(stream_wrapper_register('omega-partial', PartialWriteStreamWrapper::class));
        PartialWriteStreamWrapper::$written = '';
        PartialWriteStreamWrapper::$writeCalls = 0;
        PartialWriteStreamWrapper::$stopAfterPartialWrite = false;

        try {
            $source = $this->streamContaining('abcdef');
            $target = new Stream('omega-partial://destination', 'w+b');

            self::assertSame(6, $source->copyTo($target, bufferSize: 6));
            self::assertSame('abcdef', PartialWriteStreamWrapper::$written);
            self::assertSame(5, PartialWriteStreamWrapper::$writeCalls);
            $target->close();
        } finally {
            stream_wrapper_unregister('omega-partial');
        }
    }

    public function testCopyToProgressesWithBoundedPartialWrites(): void
    {
        self::assertTrue(stream_wrapper_register('omega-bounded-partial', BoundedPartialWriteStreamWrapper::class));
        BoundedPartialWriteStreamWrapper::$calls = 0;
        try {
            $source = $this->streamContaining('abc');
            $target = new Stream('omega-bounded-partial://destination', 'w+b');

            self::assertSame(3, $source->copyTo($target, bufferSize: 3));
            self::assertSame(3, BoundedPartialWriteStreamWrapper::$calls);
            $target->close();
        } finally {
            stream_wrapper_unregister('omega-bounded-partial');
        }
    }

    public function testCopyToRejectsAZeroByteDestinationWrite(): void
    {
        self::assertTrue(stream_wrapper_register('omega-zero-write', ZeroWriteStreamWrapper::class));
        ZeroWriteStreamWrapper::$calls = 0;
        try {
            $source = $this->streamContaining('abc');
            $target = new Stream('omega-zero-write://destination', 'w+b');
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('accepted zero bytes');
            $source->copyTo($target, bufferSize: 3);
        } finally {
            stream_wrapper_unregister('omega-zero-write');
        }
    }

    public function testCopyToStopsWhenProgressBecomesImpossibleAfterPartialWrite(): void
    {
        self::assertTrue(stream_wrapper_register('omega-one-zero-write', OneThenZeroWriteStreamWrapper::class));
        OneThenZeroWriteStreamWrapper::$calls = 0;
        try {
            $source = $this->streamContaining('ab');
            $target = new Stream('omega-one-zero-write://destination', 'w+b');

            try {
                $source->copyTo($target, bufferSize: 2);
                self::fail('Copy must stop when the destination stops making progress.');
            } catch (RuntimeException $exception) {
                self::assertSame('Destination stream accepted zero bytes.', $exception->getMessage());
            }
            self::assertGreaterThan(1, OneThenZeroWriteStreamWrapper::$calls);
            self::assertLessThanOrEqual(8, OneThenZeroWriteStreamWrapper::$calls);
            $target->close();
        } finally {
            stream_wrapper_unregister('omega-one-zero-write');
        }
    }

    public function testCopyToAtEofWritesNothingAndRequiresReadableSource(): void
    {
        $source = $this->streamContaining('data');
        $source->getContents();
        $target = new Stream();
        self::assertSame(0, $source->copyTo($target));

        $writeOnly = new Stream(fopen('php://output', 'wb'));
        $this->expectException(RuntimeException::class);
        $writeOnly->copyTo(new Stream());
    }

    public function testReadRejectsUnreadableStream(): void
    {
        $writeOnly = new Stream(fopen('php://output', 'wb'));

        $this->expectException(RuntimeException::class);
        $writeOnly->read(1);
    }

    public function testContentAndIteratorsRejectUnreadableStreams(): void
    {
        $writeOnly = new Stream(fopen('php://output', 'wb'));

        foreach (
            [
                static fn () => $writeOnly->getContents(),
                static fn () => iterator_to_array($writeOnly->lines()),
                static fn () => iterator_to_array($writeOnly->csvRows()),
            ] as $read
        ) {
            try {
                $read();
                self::fail('Unreadable streams must reject content operations.');
            } catch (RuntimeException) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function testCopyToRejectsInvalidConfigurations(): void
    {
        $stream = $this->streamContaining('data');
        $readOnly = new Stream('php://memory', 'rb');

        try {
            $stream->copyTo($stream);
            self::fail('Copying a stream onto itself must be rejected.');
        } catch (InvalidArgumentException) {
            self::addToAssertionCount(1);
        }

        try {
            $stream->copyTo(new Stream(), bufferSize: 0);
            self::fail('A non-positive buffer size must be rejected.');
        } catch (InvalidArgumentException) {
            self::addToAssertionCount(1);
        }

        $this->expectException(RuntimeException::class);
        $stream->copyTo($readOnly);
    }

    public function testCopyToRejectsEmptyReadBeforeEofWithoutRetrying(): void
    {
        self::assertTrue(stream_wrapper_register('omega-empty-read', EmptyReadStreamWrapper::class));
        $source = new Stream('omega-empty-read://source/stalled', 'rb');
        $target = new Stream();
        try {
            $exception = null;
            try {
                $source->copyTo($target, bufferSize: 3);
            } catch (RuntimeException $error) {
                $exception = $error;
            }
            self::assertInstanceOf(RuntimeException::class, $exception);
            self::assertSame('Source stream returned no data before EOF.', $exception->getMessage());
            self::assertSame(2, EmptyReadStreamWrapper::$readCalls);
            self::assertFalse($source->eof());
            $target->rewind();
            self::assertSame('abc', $target->getContents());
        } finally {
            $source->close();
            $target->close();
            stream_wrapper_unregister('omega-empty-read');
        }
    }

    public function testCopyToAcceptsEmptyReadThatReachesEof(): void
    {
        self::assertTrue(stream_wrapper_register('omega-empty-eof', EmptyReadStreamWrapper::class));
        $source = new Stream('omega-empty-eof://source/eof', 'rb');
        $target = new Stream();
        try {
            self::assertSame(3, $source->copyTo($target, bufferSize: 3));
            self::assertSame(2, EmptyReadStreamWrapper::$readCalls);
            self::assertTrue($source->eof());
            self::assertSame(0, $source->copyTo($target));
            $target->rewind();
            self::assertSame('abc', $target->getContents());
        } finally {
            $source->close();
            $target->close();
            stream_wrapper_unregister('omega-empty-eof');
        }
    }

    public function testEmptyNativeWrapperModeIsNotWritable(): void
    {
        self::assertTrue(stream_wrapper_register('omega-empty-mode', EmptyReadStreamWrapper::class));
        $stream = new Stream('omega-empty-mode://source', '');
        try {
            self::assertSame('', $stream->getMetadata('mode'));
            self::assertFalse($stream->isReadable());
            self::assertFalse($stream->isWritable());
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Stream is not writable.');
            $stream->write('data');
        } finally {
            $stream->close();
            stream_wrapper_unregister('omega-empty-mode');
        }
    }

    private function streamContaining(string $contents): Stream
    {
        $stream = new Stream();
        $stream->write($contents);
        $stream->rewind();

        return $stream;
    }
}
