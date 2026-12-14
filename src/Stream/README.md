# Stream — Owned streams and incremental I/O

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Stream: Owned streams and incremental I/O" width="100%">

Wrap native PHP streams with explicit ownership, chunked copying, line generators and CSV generators. Keep large payloads out of result arrays.

## What does this module provide?

- Owned resource lifecycle.
- Chunked copying and line/CSV generators.

Copy exports in chunks and transform CSV records one at a time; bound record size in the input contract.

## What are the requirements?

PHP 8.4/8.5/8.6. The package requires mbstring even when this module does not call it directly. No external runtime packages. Install `omegaalfa/utils` as described in the [main README](../../README.md).

Native streams and enabled wrappers; wrappers, network access and buffering follow PHP configuration. No PSR stream interface is implemented.

Save each example separately as `example.php` at the application root (containing `vendor/`) and run `php example.php` there. Examples use synthetic data and do not target real production directories. They also work in this checkout after `composer install`.

## Quick Start: how do I use Stream?

Copy remaining bytes in chunks

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Stream\Stream;

require getcwd() . '/vendor/autoload.php';

try {
    $input = new Stream();
    $output = new Stream();
    try {
        $input->write("order,total\n42,10\n");
        $input->rewind();
        $bytes = $input->copyTo($output, bufferSize: 8);
        $output->rewind();
        echo $bytes, PHP_EOL, $output->getContents();
    } finally { $input->close(); $output->close(); }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## How can I transform CSV records without collecting the input?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Stream\Stream;
use Omegaalfa\Utils\Json\Json;

require getcwd() . '/vendor/autoload.php';

try {
    $input = new Stream();
    try {
        $input->write("id,units\nORD-42,2\nORD-43,3\n");
        $header = true;
        foreach ($input->csvRows(escape: '') as $row) {
            if ($header) { $header = false; continue; }
            if (count($row) !== 2 || $row[0] === null || !ctype_digit($row[1] ?? '')) {
                throw new UnexpectedValueException('Invalid CSV order record.');
            }
            echo Json::encode(['id' => $row[0], 'units' => (int) $row[1]]), PHP_EOL;
        }
    } finally { $input->close(); }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Advanced: How can I transfer handle ownership explicitly?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Stream\Stream;

require getcwd() . '/vendor/autoload.php';

try {
    $stream = new Stream();
    $stream->write('ORD-42');
    $resource = $stream->detach();
    try {
        $stream->close(); // Does not close the detached resource.
        if (!is_resource($resource)) { throw new LogicException('Ownership was not transferred.'); }
        rewind($resource);
        echo stream_get_contents($resource), PHP_EOL;
    } finally { if (is_resource($resource)) { fclose($resource); } }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Which contracts and edge cases matter?

- The wrapper owns an attached resource and closes it on close/destruction/replacement. detach transfers ownership to the caller. Shared aliases to the same native handle do not create independent ownership.
- write can return a partial byte count. copyTo completes partial writes, fails on zero writes or empty reads before EOF, and never waits for readiness. It starts at current position and leaves already copied bytes on failure.
- lines/csvRows defer validation until iteration and rewind by default; use rewind:false on non-seekable input. lines keeps line endings; CSV blank records may be [null]. countLines rewinds then consumes without restoring position.
- getContents materializes remaining bytes. String conversion rewinds seekable input, consumes it and converts RuntimeException to an empty string. Do not use it where I/O failure must be distinguished from empty content.
- CSV separator/enclosure must be one byte and escape at most one byte; empty escape avoids PHP implicit-escape behavior. Native fgets/fgetcsv false ends iteration; generators do not distinguish every read failure from EOF.

```mermaid
flowchart LR
    A[Native handle] --> B[Stream owns handle]
    B -->|close or destruction| C[Handle closed]
    B -->|detach| D[Caller owns handle]
    D -->|caller closes| C
```

## Which practices should I follow or avoid?

- Use try/finally and distinct source/destination handles. Do not treat this synchronous wrapper as an asynchronous readiness loop.
- php://temp may spill to disk. A single long line/CSV record and a consumer that accumulates values can still use substantial memory.

The exceptions below describe library behavior and the shown calls, not a closed list. TypeError, ValueError, OS/extension failures and user-code exceptions may propagate. Do not suppress I/O or invalid-data failures as success.

## What do the recorded benchmarks establish?

Historical PHP 8.4 copyTo to /dev/null used a 33840-byte incremental peak at both 1 MiB and 16 MiB; medians were 0.569 ms and 9.422 ms. This supports bounded buffering for that workload, not every wrapper or record size. Copying is not equivalent to materializing Filesystem.read.

Historical Phase 4 references: three rounds, five warmups and 30 samples per case; Bookworm Docker, CPUs 0–3, four-CPU quota, 512 MiB, Xdebug/JIT disabled. Medians and p95 aggregated across rounds are not a global percentile. These are not SLAs or new measurements of this checkout. The separate lazy study uses five/ten samples and is incomplete; do not combine its samples with the earlier matrix.

Memory denotes incremental PHP allocation, not RSS. Caches, extensions, wrappers and host services limit generalization. See [methodology](../../benchmarks/README.md) and [results with limitations](../../benchmarks/results/SUMMARY.md).

## What is the complete public API?

Signatures below come from the current code and preserve parameter names. `—` means no declared return (for example, a constructor), or no explicit exception in the failure column; native failures are still possible. PHPDoc refines arrays, callables and resources; it does not provide runtime schema validation. T denotes the target class and TResult the inferred operation result.

<a id="stream"></a>
### `Omegaalfa\Utils\Stream\Stream`

[Source](Stream.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="stream-__construct"></a>`__construct(mixed $resource = 'php://temp', string $mode = 'r+b')` | `—` | Open URI in mode or take ownership of an existing native stream; default is php://temp r+b. | InvalidArgumentException; RuntimeException; native stream errors |
| <a id="stream-__destruct"></a>`__destruct()` | `—` | Close the owned handle if still attached. | native fclose errors |
| <a id="stream-__tostring"></a>`__toString(): string` | `string` | Rewind if seekable, consume readable content; return empty on RuntimeException or unreadable mode. | other native errors may propagate |
| <a id="stream-attach"></a>`attach(mixed $resource, string $mode = 'r+b'): void` | `void` | Validate/open replacement, close the previous owned handle, then own replacement; avoid aliases to the same handle. | InvalidArgumentException; RuntimeException; native stream errors |
| <a id="stream-getresource"></a>`getResource()` | `resource` | Return the attached native stream; caller must respect ownership. PHPDoc types: `return: resource`. | RuntimeException |
| <a id="stream-detach"></a>`detach()` | `resource\|null` | Return the resource and relinquish ownership; null if none remains. PHPDoc types: `return: resource\|null`. | — |
| <a id="stream-close"></a>`close(): void` | `void` | Detach and close once; repeated calls are safe. | native fclose errors |
| <a id="stream-getsize"></a>`getSize(): ?int` | `?int` | Return fstat size or null on fstat failure; wrapper-dependent sizes need not represent remaining bytes. PHPDoc types: `return: int\|null`. | RuntimeException |
| <a id="stream-tell"></a>`tell(): int` | `int` | Return current byte position. | RuntimeException |
| <a id="stream-eof"></a>`eof(): bool` | `bool` | Return current native feof state; it may change after reading. | RuntimeException |
| <a id="stream-isseekable"></a>`isSeekable(): bool` | `bool` | Read seekable capability from live metadata. | RuntimeException |
| <a id="stream-seek"></a>`seek(int $offset, int $whence = Omegaalfa\Utils\Stream\SEEK_SET): void` | `void` | Seek by byte offset using SEEK_SET/CUR/END; fail when unsupported. | RuntimeException; native ValueError |
| <a id="stream-rewind"></a>`rewind(): void` | `void` | Seek to byte zero; fail for non-seekable input. | RuntimeException |
| <a id="stream-iswritable"></a>`isWritable(): bool` | `bool` | Interpret native mode; empty mode is false, plus enables writes. | RuntimeException |
| <a id="stream-write"></a>`write(string $data): int` | `int` | Write bytes once and return actual count, which can be partial or zero. | RuntimeException |
| <a id="stream-copyto"></a>`copyTo(Omegaalfa\Utils\Stream\Stream $out, int $bufferSize = 8192): int` | `int` | Copy from current position with positive bufferSize; reject same object, zero writes and no-progress reads before EOF. | InvalidArgumentException; RuntimeException |
| <a id="stream-isreadable"></a>`isReadable(): bool` | `bool` | Interpret read/plus flags from native mode metadata. | RuntimeException |
| <a id="stream-read"></a>`read(int $length): string` | `string` | Read up to length bytes; zero returns empty even before readability checks; negatives are invalid. | InvalidArgumentException; RuntimeException |
| <a id="stream-getcontents"></a>`getContents(): string` | `string` | Materialize remaining readable content from current position. | RuntimeException |
| <a id="stream-getmetadata"></a>`getMetadata(?string $key = null): mixed` | `mixed` | Return all native metadata or one key; an unknown key returns null. PHPDoc types: `return: array<string, mixed>\|mixed\|null`. | RuntimeException |
| <a id="stream-lines"></a>`lines(bool $rewind = true): Generator` | `Generator` | Yield strings with line terminators; rewind defaults true; non-seekable inputs need false. PHPDoc types: `return: Generator<int, string>`. | deferred RuntimeException |
| <a id="stream-csvrows"></a>`csvRows(string $separator = ',', string $enclosure = '"', string $escape = '', bool $rewind = true): Generator` | `Generator` | Yield list<string\|null> records with explicit one-byte CSV controls; escape may be empty; rewind defaults true. PHPDoc types: `return: Generator<int, list<string\|null>>`. | deferred InvalidArgumentException/RuntimeException; native ValueError |
| <a id="stream-countlines"></a>`countLines(): int` | `int` | Rewind and consume lines, returning their count; position is not restored. | RuntimeException |

## How can I compose and verify these contracts?

Related modules: [Filesystem](../Filesystem/README.md), [Json](../Json/README.md).

Contracts exercised by existing tests: [StreamTest.php](../../tests/Stream/StreamTest.php).

[API index](../../docs/API_REFERENCE.md) · [Operational limitations](../../docs/OPERATIONS.md).
