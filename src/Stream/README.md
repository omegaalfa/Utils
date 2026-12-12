# Incremental stream I/O

[English](README.md) | [Português (Brasil)](../../docs/pt-BR/modules/Stream.md)

This `omegaalfa/utils` component supports PHP 8.4, 8.5, and 8.6 and has no external runtime packages. See the [main README](../../README.md) for installation and extension requirements.

## Usage

Save this example as `example.php` at the application root (the directory containing `vendor/`) and run `php example.php` there. It also works in this checkout after `composer install`.

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Stream\Stream;

require getcwd() . '/vendor/autoload.php';

try {
    $source = new Stream('php://temp', 'r+b');
    $target = new Stream('php://temp', 'r+b');
    try {
        $source->write("first\nsecond\n");
        $source->rewind();
        echo 'Bytes: ', $source->copyTo($target), PHP_EOL;
        foreach ($target->lines() as $line) {
            echo $line;
        }
    } finally {
        $source->close();
        $target->close();
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Contracts to preserve

The constructor and attach() take ownership of the resource; close()/destruction close it. detach() transfers responsibility to the caller. attach() closes the previous stream after validating/opening the new one; do not attach the same handle. read(0) returns empty; reads/writes may be partial. copyTo() starts at the current position, completes partial writes, and throws if the destination accepts zero bytes; an empty read ends the loop only at EOF and otherwise throws RuntimeException immediately. This is not a non-blocking event loop. lines()/csvRows() rewind by default; use rewind:false for non-seekable streams. Generators validate during iteration. CSV row size is the full record, not bufferSize. getContents()/string conversion materialize data; string conversion catches RuntimeException and returns empty.

## Errors and limitations

InvalidArgumentException is thrown for invalid resources, buffers, or controls; RuntimeException for closed streams, incompatible modes, and I/O/seek failures. URI access is not confined; validate protocols and paths. The buffer does not limit consumer memory or php://temp storage, which may spill to disk.

## API reference

The [complete API reference](../../docs/API_REFERENCE.md) lists declared methods, named parameters, defaults, types, public properties, and PHPDoc annotations. See also the [module source](.) and [operational limitations](../../docs/OPERATIONS.md).

## What memory efficiency was measured?

In the [reproducible results](../../benchmarks/results/SUMMARY.md), copying to /dev/null with the default buffer retained an incremental PHP allocation peak of about 34 KiB for inputs from 1 KiB to 16 MiB on all three runtimes. Materializing a 16 MiB read used about 16 MiB more. These are different contracts, measured with tmpfs/warm cache; they do not measure RSS or guarantee constant memory for huge lines/CSV rows or consumers that accumulate data.

## Copy integrity and stream modes

`copyTo()` no longer reports a successful partial copy if the source returns an
empty string before EOF. It throws RuntimeException without retrying or waiting;
bytes already written remain in the destination. There is no rollback. EOF
(including an empty read that reaches EOF) remains normal completion, and partial
destination writes are still completed. This does not add asynchronous support:
underlying blocking reads can still block according to the wrapper configuration.

`isWritable()` returns false for empty mode metadata. Existing wrapper support,
public signatures, and recognized non-empty read/write modes are unchanged.
