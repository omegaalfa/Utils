# Cli — Small typed command-line applications

[English](README.md) | [Português (Brasil)](README.pt-BR.md)

<img src="module.svg" alt="Cli: Small typed command-line applications" width="100%">

Register commands, parse argv tokens, render terminal output and show progress without a console framework.

## What does this module provide?

- Typed command handlers and exit codes.
- Lightweight options, tables and progress.

Create operational commands with explicit argument validation, stable exit codes and bounded status output.

## What are the requirements?

PHP 8.4/8.5/8.6. The package requires mbstring even when this module does not call it directly. No external runtime packages. Install `omegaalfa/utils` as described in the [main README](../../README.md).

CLI SAPI and native stream resources; mbstring for table display widths. Application handlers receive Input and Output and return an exit-code integer.

Save each example separately as `example.php` at the application root (containing `vendor/`) and run `php example.php` there. Examples use synthetic data and do not target real production directories. They also work in this checkout after `composer install`.

## Quick Start: how do I use Cli?

Register and invoke a typed command

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Cli\Application;
use Omegaalfa\Utils\Cli\Input;
use Omegaalfa\Utils\Cli\Output;

require getcwd() . '/vendor/autoload.php';

try {
    $app = new Application('Orders', '1.0.0');
    $app->command('order:show', 'Show one order', static function (Input $input, Output $output): int {
        $id = $input->argument(0);
        if ($id === null) { $output->error('Order ID is required.'); return 2; }
        $output->writeln('Order ' . $id);
        return 0;
    });
    $status = $app->run(['orders', 'order:show', 'ORD-42'], new Output(colors: false));
    if ($status !== 0) { throw new RuntimeException('Command failed.'); }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## How can I parse an option and validate its value before use?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Cli\Input;
use Omegaalfa\Utils\Cli\Output;

require getcwd() . '/vendor/autoload.php';

try {
    $input = new Input(['--limit=25', '--dry-run', '--', '--literal-order']);
    $limitText = $input->option('limit', '10');
    if (!is_string($limitText) || filter_var($limitText, FILTER_VALIDATE_INT) === false) {
        throw new InvalidArgumentException('limit must be an integer.');
    }
    $output = new Output(colors: false);
    $output->table(['Option', 'Value'], [['limit', (int) $limitText], ['dry-run', $input->hasOption('dry-run')]]);
    echo $input->argument(0), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Advanced: How can I render progress to an owned memory fixture?

```php
<?php

declare(strict_types=1);

use Omegaalfa\Utils\Cli\Output;
use Omegaalfa\Utils\Cli\ProgressBar;

require getcwd() . '/vendor/autoload.php';

try {
    $buffer = fopen('php://temp', 'r+b');
    if ($buffer === false) { throw new RuntimeException('Cannot open buffer.'); }
    try {
        $output = new Output(stdout: $buffer, stderr: $buffer, colors: false);
        $progress = new ProgressBar($output, max: 3, width: 12);
        $progress->start();
        foreach (['ORD-42', 'ORD-43', 'ORD-44'] as $order) { $progress->advance(); }
        $progress->finish();
        if ($progress->current() !== 3) { throw new LogicException('Unexpected progress.'); }
        rewind($buffer); echo stream_get_contents($buffer);
    } finally { fclose($buffer); }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
```

## Which contracts and edge cases matter?

- run accepts full argv including program and command. Help/list returns 0; unknown commands and caught handler exceptions return 1. Handler exception messages are printed without redaction.
- Input supports --name=value, --flag, -abc flags, -n=value and -- terminator. It does not bind --name value: value remains positional. Repeated options keep the last value; there is no option schema.
- Output borrows injected streams rather than closing them. It validates stream type but does not promise full-write retries. Tables require equal column counts and materialize normalized cells.
- ProgressBar max/width must be positive; step must be non-negative. Progress caps at max; intermediate frames use carriage return, finish adds a newline.

## Which practices should I follow or avoid?

- Validate option types before casting: missing, boolean flag and string values are distinct. Avoid escape sequences from untrusted terminal input.
- Return deliberate exit codes and avoid printing secrets in handler exceptions. Disable colors when writing machine-readable output.

The exceptions below describe library behavior and the shown calls, not a closed list. TypeError, ValueError, OS/extension failures and user-code exceptions may propagate. Do not suppress I/O or invalid-data failures as success.

## What is the complete public API?

Signatures below come from the current code and preserve parameter names. `—` means no declared return (for example, a constructor), or no explicit exception in the failure column; native failures are still possible. PHPDoc refines arrays, callables and resources; it does not provide runtime schema validation. T denotes the target class and TResult the inferred operation result.

<a id="application"></a>
### `Omegaalfa\Utils\Cli\Application`

[Source](Application.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="application-__construct"></a>`__construct(string $name = 'Console', string $version = '1.0.0')` | `—` | Set application name and version used by help output. | — |
| <a id="application-command"></a>`command(string $name, string $description, callable $handler): Omegaalfa\Utils\Cli\Application` | `Omegaalfa\Utils\Cli\Application` | Register a unique name matching the command pattern and handler(Input, Output): int; return this application. PHPDoc types: `$handler: callable(Input, Output): int`. | InvalidArgumentException |
| <a id="application-run"></a>`run(?array $argv = null, ?Omegaalfa\Utils\Cli\Output $output = null): int` | `int` | Consume full argv; show help/list, dispatch command or return 1 on unknown command/caught handler failure. PHPDoc types: `$argv: list<string>\|null`. | Output errors; handler errors are caught |

<a id="input"></a>
### `Omegaalfa\Utils\Cli\Input`

[Source](Input.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="input-__construct"></a>`__construct(array $tokens)` | `—` | Parse token list without program/command into positional arguments and string/boolean options. PHPDoc types: `$tokens: list<string>`. | native TypeError for malformed token values |
| <a id="input-argument"></a>`argument(int $index, ?string $default = null): ?string` | `?string` | Read zero-based positional index or nullable default; negative absent indexes use default. | — |
| <a id="input-arguments"></a>`arguments(): array` | `array` | Return sequential positional arguments after option parsing and -- termination. PHPDoc types: `return: list<string>`. | — |
| <a id="input-option"></a>`option(string $name, string\|bool\|null $default = null): string\|bool\|null` | `string\|bool\|null` | Return option string/flag or supplied default; boolean true is distinct from a value string. | — |
| <a id="input-hasoption"></a>`hasOption(string $name): bool` | `bool` | Check whether an option name was supplied, independent of its stored value. | — |
| <a id="input-options"></a>`options(): array` | `array` | Return all parsed name-keyed string/boolean options. PHPDoc types: `return: array<string, string\|bool>`. | — |

<a id="output"></a>
### `Omegaalfa\Utils\Cli\Output`

[Source](Output.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="output-__construct"></a>`__construct(mixed $stdout = null, mixed $stderr = null, mixed $stdin = null, ?bool $colors = null)` | `—` | Borrow supplied stdout/stderr/stdin streams or CLI constants; colors=null uses stdout terminal detection. | InvalidArgumentException; Error outside CLI defaults |
| <a id="output-write"></a>`write(string $text): void` | `void` | Write text to stdout once; a false native write raises an exception. | RuntimeException |
| <a id="output-writeln"></a>`writeln(string $text = ''): void` | `void` | Write text plus PHP_EOL to stdout. | RuntimeException |
| <a id="output-error"></a>`error(string $text): void` | `void` | Write a red-styled line to stderr if colors are enabled. | RuntimeException |
| <a id="output-success"></a>`success(string $text): void` | `void` | Write a green-styled line to stdout if colors are enabled. | RuntimeException |
| <a id="output-style"></a>`style(string $text, string $color): string` | `string` | Return supported ANSI color wrapper or unchanged text; unknown color always fails. | InvalidArgumentException |
| <a id="output-ask"></a>`ask(string $question, ?string $default = null): ?string` | `?string` | Prompt on stdout and read one trimmed stdin line; empty input or EOF uses default. | RuntimeException; native stream errors |
| <a id="output-table"></a>`table(array $headers, array $rows): void` | `void` | Materialize rows with display-width padding; every row must match header count; bool/null receive explicit textual formatting. PHPDoc types: `$headers: list<string>; $rows: list<list<string\|int\|float\|bool\|null>>`. | InvalidArgumentException; RuntimeException |

<a id="progressbar"></a>
### `Omegaalfa\Utils\Cli\ProgressBar`

[Source](ProgressBar.php).

| Method, named parameters and defaults | Return | Contract | Exceptions/failures |
|---|---|---|---|
| <a id="progressbar-__construct"></a>`__construct(Omegaalfa\Utils\Cli\Output $output, int $max, int $width = 30)` | `—` | Use an Output and positive maximum/width; default width is 30. | InvalidArgumentException |
| <a id="progressbar-start"></a>`start(): void` | `void` | Reset current progress to zero and render a carriage-return frame. | Output RuntimeException |
| <a id="progressbar-advance"></a>`advance(int $step = 1): void` | `void` | Add non-negative step, cap at max and redraw. | InvalidArgumentException; Output RuntimeException |
| <a id="progressbar-finish"></a>`finish(): void` | `void` | Set current to maximum and print final frame with newline. | Output RuntimeException |
| <a id="progressbar-current"></a>`current(): int` | `int` | Return current progress counter. | — |

## How can I compose and verify these contracts?

Related modules: [Process](../Process/README.md), [Profiler](../Profiler/README.md).

Contracts exercised by existing tests: [CliTest.php](../../tests/Cli/CliTest.php).

[API index](../../docs/API_REFERENCE.md) · [Operational limitations](../../docs/OPERATIONS.md).
