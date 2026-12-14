# ScriptRunner — Discover and run trusted PHP routines

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="ScriptRunner: Discover and run trusted PHP routines" width="100%">

Browse registered script directories or execute a selected PHP script with captured output and an explicit file-identity check.

## What does this module provide?

- Natural-order browsing of trusted roots.
- Separate process results and inode identity checks.

Provide an internal operator menu over reviewed maintenance scripts; run it under the least-privileged appropriate user.

## What are the requirements?

PHP 8.4/8.5/8.6. The package requires mbstring even when this module does not call it directly. No external runtime packages. Install `omegaalfa/utils` as described in the [main README](../../README.md).

CLI streams, SPL, stat device/inode identity, enabled proc_open/proc_close and writable temporary storage. The PHP executable must be available.

Save each example separately as `example.php` at the application root (containing `vendor/`) and run `php example.php` there. Examples use synthetic data and do not target real production directories. They also work in this checkout after `composer install`.

## Quick Start: how do I use ScriptRunner?

Execute a private synthetic script

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\ScriptRunner\Script;
use Omegaalfa\Utils\ScriptRunner\ScriptExecutor;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-script-' . bin2hex(random_bytes(8));
    if (!mkdir($directory, 0700)) { throw new RuntimeException('Cannot create fixture directory.'); }
    $path = $directory . '/report.php';
    try {
        file_put_contents($path, '<?php declare(strict_types=1); echo "ORD-42";');
        $script = new Script($path, 'report.php');
        $result = (new ScriptExecutor([$directory]))->execute($script);
        if ($result->exitCode !== 0 || $result->stdout !== 'ORD-42') {
            throw new RuntimeException('Script result did not match the expected contract.');
        }
        echo $result->stdout, PHP_EOL;
    } finally { unlink($path); rmdir($directory); }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## How can I inspect a root and use a non-interactive menu fixture?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\ScriptRunner\ScriptFinder;
use Omegaalfa\Utils\ScriptRunner\Terminal;
use Omegaalfa\Utils\ScriptRunner\TerminalMenu;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-menu-' . bin2hex(random_bytes(8));
    if (!mkdir($directory, 0700)) { throw new RuntimeException('Cannot create fixture directory.'); }
    $input = fopen('php://temp', 'r+b'); $output = fopen('php://temp', 'r+b');
    if ($input === false || $output === false) { throw new RuntimeException('Cannot open fixture streams.'); }
    try {
        $finder = new ScriptFinder([$directory]);
        if ($finder->entries($directory)['scripts'] !== []) { throw new LogicException('Expected an empty root.'); }
        fwrite($input, "invalid\n1\n"); rewind($input);
        $terminal = new Terminal($input, $output, $output);
        $choice = (new TerminalMenu($terminal))->choose('Actions', ['Inspect'], 'Exit');
        if ($choice !== 1) { throw new LogicException('Expected the first action.'); }
        echo 'Menu fixture selected action 1.', PHP_EOL;
    } finally { fclose($input); fclose($output); rmdir($directory); }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Advanced: How can I run the browser with deterministic input?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\ScriptRunner\ScriptRunner;
use Omegaalfa\Utils\ScriptRunner\Terminal;

require getcwd() . '/vendor/autoload.php';

try {
    $directory = sys_get_temp_dir() . '/omega-doc-browser-' . bin2hex(random_bytes(8));
    if (!mkdir($directory, 0700)) { throw new RuntimeException('Cannot create fixture directory.'); }
    $input = fopen('php://temp', 'r+b'); $output = fopen('php://temp', 'r+b');
    if ($input === false || $output === false) { throw new RuntimeException('Cannot open fixture streams.'); }
    try {
        file_put_contents($directory . '/job.php', '<?php echo "demo";');
        fwrite($input, "0\n"); rewind($input); // Exit at the root menu, without starting a job.
        $terminal = new Terminal($input, $output, $output);
        (new ScriptRunner([$directory], terminal: $terminal))->run();
        rewind($output); echo stream_get_contents($output);
    } finally { fclose($input); fclose($output); unlink($directory . '/job.php'); rmdir($directory); }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Which contracts and edge cases matter?

- ScriptFinder excludes hidden paths and symlinks, lists immediate entries in natural case-insensitive order and restricts entries to registered roots. roots disambiguates equal basenames with full paths.
- Script snapshots device/inode, not a content hash. ScriptExecutor rejects final symlinks, changed identity, unreadable/non-PHP paths and paths outside allowed directories. In-place edits and TOCTOU are not eliminated.
- Execution uses [phpBinary, scriptPath], closes stdin and sets cwd to the script directory. There is no timeout or output cap; temporary disk and final output strings can grow without bound.
- Scripts run with the current user permissions and inherited environment. This is not a sandbox; descendants are not supervised. Error messages omit executable/script arguments, but traces, result fields and output remain unredacted.
- TerminalMenu returns 0 on zero choice or EOF. ScriptRunner displays Portuguese menu messages, catches execution/configuration failures and returns void rather than an exit code.

## Which practices should I follow or avoid?

- Allow only trusted, access-controlled script roots. File identity checks do not make uploaded PHP safe to execute.
- Use Process for finite timeout/output budgets. Do not return captured script output to untrusted clients without review.

The exceptions below describe library behavior and the shown calls, not a closed list. TypeError, ValueError, OS/extension failures and user-code exceptions may propagate. Do not suppress I/O or invalid-data failures as success.

## What is the complete public API?

Signatures below come from the current code and preserve parameter names. `—` means no declared return (for example, a constructor), or no explicit exception in the failure column; native failures are still possible. PHPDoc refines arrays, callables and resources; it does not provide runtime schema validation. T denotes the target class and TResult the inferred operation result.

<a id="script"></a>
### `Omegaalfa\Utils\ScriptRunner\Script`

[Source](Script.php).

Public fields (direct constructors enforce native types, not domain rules):

| Field | Type | Readonly |
|---|---|---|
| `$path` | `string` | yes |
| `$relativePath` | `string` | yes |

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="script-__construct"></a>`__construct(string $path, string $relativePath)` | `—` | Capture path/relativePath plus current device/inode; reject final symlink or missing regular file. | InvalidArgumentException |
| <a id="script-name"></a>`name(): string` | `string` | Return basename of the original selected path. | — |
| <a id="script-hassameidentity"></a>`hasSameIdentity(string $path): bool` | `bool` | Compare current stat device/inode to captured values; not a content comparison. | — |

<a id="scriptexecutionresult"></a>
### `Omegaalfa\Utils\ScriptRunner\ScriptExecutionResult`

[Source](ScriptExecutionResult.php).

Public fields (direct constructors enforce native types, not domain rules):

| Field | Type | Readonly |
|---|---|---|
| `$script` | `Omegaalfa\Utils\ScriptRunner\Script` | yes |
| `$stdout` | `string` | yes |
| `$stderr` | `string` | yes |
| `$exitCode` | `int` | yes |

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="scriptexecutionresult-__construct"></a>`__construct(Omegaalfa\Utils\ScriptRunner\Script $script, string $stdout, string $stderr, int $exitCode)` | `—` | Store readonly script/stdout/stderr/exitCode without execution or redaction. | — |

<a id="scriptexecutor"></a>
### `Omegaalfa\Utils\ScriptRunner\ScriptExecutor`

[Source](ScriptExecutor.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="scriptexecutor-__construct"></a>`__construct(array $allowedDirectories, string $phpBinary = Omegaalfa\Utils\ScriptRunner\PHP_BINARY)` | `—` | Resolve non-empty allowed directory list and validate PHP binary string; reject final symlink roots. PHPDoc types: `$allowedDirectories: list<string>`. | InvalidArgumentException |
| <a id="scriptexecutor-execute"></a>`execute(Omegaalfa\Utils\ScriptRunner\Script $script): Omegaalfa\Utils\ScriptRunner\ScriptExecutionResult` | `Omegaalfa\Utils\ScriptRunner\ScriptExecutionResult` | Revalidate selected PHP file/identity/confinement, execute with script-directory cwd and materialize separate output; no timeout or output cap. | RuntimeException |

<a id="scriptfinder"></a>
### `Omegaalfa\Utils\ScriptRunner\ScriptFinder`

[Source](ScriptFinder.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="scriptfinder-__construct"></a>`__construct(array $directories)` | `—` | Canonicalize/deduplicate readable non-symlink registered roots; list must not be empty. PHPDoc types: `$directories: list<string>`. | InvalidArgumentException |
| <a id="scriptfinder-roots"></a>`roots(): array` | `array` | Return list of name/path records sorted naturally; duplicate basenames use absolute names. PHPDoc types: `return: list<array{name: string, path: string}>`. | — |
| <a id="scriptfinder-entries"></a>`entries(string $directory): array` | `array` | List immediate non-hidden non-symlink directories and PHP Script objects inside a registered root; both lists naturally sorted. PHPDoc types: `return: array{     directories: list<array{name: string, path: string}>,     scripts: list<Script> }`. | RuntimeException; InvalidArgumentException; native iterator exceptions |
| <a id="scriptfinder-hasscripts"></a>`hasScripts(): bool` | `bool` | Return whether recursive discovery finds a non-hidden PHP file without following directory symlinks. | native iterator exceptions |
| <a id="scriptfinder-alloweddirectories"></a>`allowedDirectories(): array` | `array` | Return canonical allowed roots in registration order. PHPDoc types: `return: list<string>`. | — |

<a id="scriptrunner"></a>
### `Omegaalfa\Utils\ScriptRunner\ScriptRunner`

[Source](ScriptRunner.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="scriptrunner-__construct"></a>`__construct(array $directories, string $phpBinary = Omegaalfa\Utils\ScriptRunner\PHP_BINARY, ?Omegaalfa\Utils\ScriptRunner\Terminal $terminal = null)` | `—` | Store directory list, binary and optional Terminal; validation is deferred until run. PHPDoc types: `$directories: list<string>`. | — |
| <a id="scriptrunner-run"></a>`run(): void` | `void` | Run the Portuguese interactive browser; EOF/zero exits; caught errors are printed, no exit status is returned. | Terminal errors can propagate |

<a id="terminal"></a>
### `Omegaalfa\Utils\ScriptRunner\Terminal`

[Source](Terminal.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="terminal-__construct"></a>`__construct(mixed $input = null, mixed $output = null, mixed $error = null)` | `—` | Borrow native input/output/error streams or CLI constants; no ownership transfer. PHPDoc types: `$input: resource\|null; $output: resource\|null; $error: resource\|null`. | InvalidArgumentException; Error outside CLI defaults |
| <a id="terminal-clear"></a>`clear(): void` | `void` | Emit ANSI clear/home only when output is a terminal. | RuntimeException |
| <a id="terminal-title"></a>`title(string $title): void` | `void` | Print a bordered title with minimum border width 29. | RuntimeException |
| <a id="terminal-write"></a>`write(string $text): void` | `void` | Write to output once; false native writes fail. | RuntimeException |
| <a id="terminal-writeln"></a>`writeln(string $text = ''): void` | `void` | Write text plus newline to output. | RuntimeException |
| <a id="terminal-error"></a>`error(string $text): void` | `void` | Write text plus newline to error stream without color formatting. | RuntimeException |
| <a id="terminal-read"></a>`read(): ?string` | `?string` | Read and trim one input line; return null at EOF. PHPDoc types: `return: string\|null`. | RuntimeException; native stream errors |

<a id="terminalmenu"></a>
### `Omegaalfa\Utils\ScriptRunner\TerminalMenu`

[Source](TerminalMenu.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="terminalmenu-__construct"></a>`__construct(Omegaalfa\Utils\ScriptRunner\Terminal $terminal)` | `—` | Retain the Terminal used for prompts and input. | — |
| <a id="terminalmenu-choose"></a>`choose(string $title, array $items, string $zeroLabel): int` | `int` | Display a sequential item list, retry invalid choices and return integer 0..count(items); EOF returns 0. PHPDoc types: `$items: list<string>`. | Terminal RuntimeException |

## How can I compose and verify these contracts?

Related modules: [Process](../Process/README.md), [Cli](../Cli/README.md).

Contracts exercised by existing tests: [ScriptRunnerTest.php](../../tests/ScriptRunner/ScriptRunnerTest.php).

[API index](../../docs/API_REFERENCE.md) · [Operational limitations](../../docs/OPERATIONS.md).
