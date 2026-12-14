# Process — Shell-free subprocess execution

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Process: Shell-free subprocess execution" width="100%">

Execute an argv list, capture stdout/stderr separately and inspect non-zero exit codes without implicitly invoking a shell.

## What does this module provide?

- Literal argv without an implicit shell.
- Separate output, exit status and optional budgets.

Run trusted encoders, read-only health workers or conversion tools with fixed executable paths and explicit output/time budgets.

## What are the requirements?

PHP 8.4/8.5/8.6. The package requires mbstring even when this module does not call it directly. No external runtime packages. Install `omegaalfa/utils` as described in the [main README](../../README.md).

Enabled proc_open/proc_get_status/proc_terminate/proc_close and writable temporary storage; OS-specific executable availability.

Save each example separately as `example.php` at the application root (containing `vendor/`) and run `php example.php` there. Examples use synthetic data and do not target real production directories. They also work in this checkout after `composer install`.

## Quick Start: how do I use Process?

Collect a child result

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Process\Process;

require getcwd() . '/vendor/autoload.php';

try {
    $result = Process::run([PHP_BINARY, '-r', 'echo strtoupper($argv[1]);', 'order-42'],
        timeoutSeconds: 2.0, maxOutputBytes: 4096);
    if (!$result->ok()) { throw new RuntimeException('Worker returned failure.'); }
    echo $result->stdout(), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## How can I treat application failure separately from execution failure?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Process\Process;
use Omegaalfa\Utils\Process\ProcessTimedOutException;

require getcwd() . '/vendor/autoload.php';

try {
    try {
        $result = Process::run([PHP_BINARY, '-r', 'fwrite(STDERR, "rejected"); exit(2);'],
            timeoutSeconds: 2.0, maxOutputBytes: 1024);
        if ($result->exitCode() !== 2 || $result->stderr() !== 'rejected') {
            throw new LogicException('Unexpected worker result.');
        }
        echo 'The worker ran and rejected the request.', PHP_EOL;
    } catch (ProcessTimedOutException $timeout) {
        throw new RuntimeException('Worker exceeded its execution budget.', previous: $timeout);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Advanced: How can I retry an explicitly idempotent read-only worker?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Process\Process;
use Omegaalfa\Utils\Retry\Retry;

require getcwd() . '/vendor/autoload.php';

try {
    $stdout = Retry::attempt(static function (): string {
        $result = Process::run([PHP_BINARY, '-r', 'echo PHP_VERSION_ID >= 80400 ? "ready" : "unsupported";'],
            timeoutSeconds: 2.0, maxOutputBytes: 1024);
        if (!$result->ok()) { throw new RuntimeException('Read-only readiness worker failed.'); }
        return $result->stdout();
    }, attempts: 2, retryOn: [RuntimeException::class]);
    echo $stdout, PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Which contracts and edge cases matter?

- Arguments must be non-empty strings without NUL. The executable receives literal arguments, but can still interpret its own flags; validate them for the chosen program.
- Null timeout waits indefinitely. Other timeouts must be finite and positive. Polling is about 10 ms and can overshoot; timeout termination targets only the direct child, not descendants.
- Output goes to temporary files, then becomes strings. Capture is unlimited by default; maxOutputBytes is a per-stream bound checked periodically and can be exceeded before detection.
- A non-zero child exit normally returns ProcessResult rather than throwing. Start failures and output/timeout failures are distinct. Library messages omit argv, but results, traces and child output remain unredacted.

## Which practices should I follow or avoid?

- Use explicit executable paths and finite budgets for external jobs; do not append secrets to commands or logs when a safer program-specific channel exists.
- No shell is implicit; explicitly launching sh/php code still executes the supplied program. This is not a sandbox or process-group supervisor.

The exceptions below describe library behavior and the shown calls, not a closed list. TypeError, ValueError, OS/extension failures and user-code exceptions may propagate. Do not suppress I/O or invalid-data failures as success.

## What do the recorded benchmarks establish?

Historical PHP 8.4 Process.run control: median 20.616 ms including child PHP startup and polling. It excludes child memory and is not a process throughput or subprocess-tree guarantee.

Historical Phase 4 references: three rounds, five warmups and 30 samples per case; Bookworm Docker, CPUs 0–3, four-CPU quota, 512 MiB, Xdebug/JIT disabled. Medians and p95 aggregated across rounds are not a global percentile. These are not SLAs or new measurements of this checkout. The separate lazy study uses five/ten samples and is incomplete; do not combine its samples with the earlier matrix.

Memory denotes incremental PHP allocation, not RSS. Caches, extensions, wrappers and host services limit generalization. See [methodology](../../benchmarks/README.md) and [results with limitations](../../benchmarks/results/SUMMARY.md).

## What is the complete public API?

Signatures below come from the current code and preserve parameter names. `—` means no declared return (for example, a constructor), or no explicit exception in the failure column; native failures are still possible. PHPDoc refines arrays, callables and resources; it does not provide runtime schema validation. T denotes the target class and TResult the inferred operation result.

<a id="process"></a>
### `Omegaalfa\Utils\Process\Process`

[Source](Process.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="process-run"></a>`static run(array $command, ?float $timeoutSeconds = 60.0, ?string $workingDirectory = null, ?int $maxOutputBytes = null): Omegaalfa\Utils\Process\ProcessResult` | `Omegaalfa\Utils\Process\ProcessResult` | Execute literal argv, with optional finite positive timeout, cwd and per-stream output cap; close child stdin. PHPDoc types: `$command: list<string>`. | InvalidArgumentException; ProcessTimedOutException; RuntimeException |

<a id="processresult"></a>
### `Omegaalfa\Utils\Process\ProcessResult`

[Source](ProcessResult.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="processresult-__construct"></a>`__construct(array $command, string $stdout, string $stderr, int $exitCode)` | `—` | Store the command, stdout, stderr and exit code snapshot; no execution or redaction is performed. PHPDoc types: `$command: list<string>`. | — |
| <a id="processresult-command"></a>`command(): array` | `array` | Return original full argv, including potentially sensitive arguments. PHPDoc types: `return: list<string>`. | — |
| <a id="processresult-ok"></a>`ok(): bool` | `bool` | Return true exactly when exit code is zero. | — |
| <a id="processresult-successful"></a>`successful(): bool` | `bool` | Alias success check for exit code zero. | — |
| <a id="processresult-exitcode"></a>`exitCode(): int` | `int` | Return captured exit code unchanged. | — |
| <a id="processresult-stdout"></a>`stdout(): string` | `string` | Return complete captured stdout without redaction. | — |
| <a id="processresult-stderr"></a>`stderr(): string` | `string` | Return complete captured stderr without redaction. | — |

<a id="processtimedoutexception"></a>
### `Omegaalfa\Utils\Process\ProcessTimedOutException`

[Source](ProcessTimedOutException.php).

Extends RuntimeException without declared methods. Inherits __construct, getMessage, getCode, getFile, getLine, getTrace, getTraceAsString, getPrevious, __wakeup and __toString from the native Exception hierarchy.

### Which native API does the timeout exception inherit?

| Inherited method | Return | Contract |
|---|---|---|
| `__construct(string $message = '', int $code = 0, ?Throwable $previous = null)` | `—` | Initialize message, code and previous cause. |
| `__wakeup()` | `void (tentative)` | Native restoration hook, not an application initializer. |
| `getMessage(): string` | `string` | Exception message. |
| `getCode()` | `not declared` | Constructor-supplied code; return type is not declared. |
| `getFile(): string` | `string` | Origin file. |
| `getLine(): int` | `int` | Origin line. |
| `getTrace(): array` | `array` | Trace can contain sensitive arguments. |
| `getPrevious(): ?Throwable` | `?Throwable` | Previous cause or null. |
| `getTraceAsString(): string` | `string` | Text trace including origin paths. |
| `__toString(): string` | `string` | Text description including message and trace. |

Argument types are checked by the engine; restoration/serialization hooks can raise native errors. Review sensitive data before logging traces.

## How can I compose and verify these contracts?

Related modules: [Retry](../Retry/README.md), [ScriptRunner](../ScriptRunner/README.md).

Contracts exercised by existing tests: [ProcessTest.php](../../tests/Process/ProcessTest.php).

[API index](../../docs/API_REFERENCE.md) · [Operational limitations](../../docs/OPERATIONS.md).
