[English](../API_REFERENCE.md) | [Português (Brasil)](API_REFERENCE.md)

# Referência das APIs públicas

Snapshot de 12 de dezembro de 2026, extraído por Reflection do código atual: 40 classes/interfaces (incluindo LatinText interno), 195 métodos públicos declarados e 13 helpers opt-in. Métodos herdados de classes/interfaces nativas não são repetidos. Nomes de parâmetros fazem parte da API para chamadas nomeadas. Os blocos `text` são assinaturas de referência, não programas executáveis.

Os guias por módulo descrevem exceções e precondições. `TypeError`, `ValueError`, erros nativos de extensões e exceções de callbacks podem propagar; `@throws` não é uma lista exaustiva. Resources aparecem como tipos PHPDoc porque não há tipo nativo `resource`. Arrays dependem dos shapes/generics PHPDoc, não apenas do tipo nativo `array`.

Ressalvas aos PHPDocs existentes, sem editar produção nesta fase:

- Json::encode(): JSON_PARTIAL_OUTPUT_ON_ERROR prevalece sobre JSON_THROW_ON_ERROR; pode produzir saída parcial em vez de lançar.
- Session::close(): há dois blocos de comentário adjacentes; o comportamento é gravar/liberar lock quando ativa e no-op quando inativa.
- Muitos métodos de I/O não declaram todos os @throws no próprio PHPDoc. Os guias documentam RuntimeException/InvalidArgumentException e falhas nativas; ausência de tag não significa ausência de exceções.

## Omegaalfa\Utils\Arr\Arr

[Fonte](../../src/Arr/Arr.php).

### `static get(array $array, string|int $key, mixed $default = NULL): mixed`

```text
Returns the value at a dot-notation path, or $default when the path is absent.

@param array<array-key, mixed> $array
```

### `static has(array $array, string|int $key): bool`

```text
Reports whether a dot-notation path exists, including paths whose value is null.

@param array<array-key, mixed> $array
```

### `static set(array $array, string|int $key, mixed $value): array`

```text
Returns a copy with $value stored at the given path, creating nested arrays as needed.

@param array<array-key, mixed> $array

@return array<array-key, mixed>
```

### `static forget(array $array, string|int ...$keys): array`

```text
Returns a copy without the given dot-notation paths; missing paths are ignored.

@param array<array-key, mixed> $array

@return array<array-key, mixed>
```

### `static pluck(array $array, string|int $key, mixed $default = NULL): array`

```text
Extracts one value per element, keyed like the original list.

@param array<array-key, mixed> $array

@return array<array-key, mixed>
```

### `static groupBy(array $array, callable|string|int $by): array`

```text
Groups elements by a dot-notation path or a callback returning a string or integer key.

@param array<array-key, mixed> $array
@param string|int|callable(mixed, array-key): mixed $by

@return array<string|int, array<array-key, mixed>>

@throws InvalidArgumentException When the path is missing for an element or the callback returns an invalid key.
```

### `static only(array $array, array $keys): array`

```text
Returns a copy containing only the given keys, preserving nested structure.

@param array<array-key, mixed> $array
@param list<string|int> $keys

@return array<array-key, mixed>
```

### `static dot(array $array): array`

```text
Flattens nested arrays into dot-notation keys; empty arrays are kept as leaves.

@param array<array-key, mixed> $array

@return array<string, mixed>
```

### `static undot(array $array): array`

```text
Expands dot-notation keys back into nested arrays.

@param array<array-key, mixed> $array

@return array<array-key, mixed>
```

### `static first(array $array, ?callable $callback = NULL, mixed $default = NULL): mixed`

```text
Returns the first element (or first match), or $default when none exists.

@param array<array-key, mixed> $array
@param null|callable(mixed, array-key): bool $callback
```

### `static last(array $array, ?callable $callback = NULL, mixed $default = NULL): mixed`

```text
Returns the last element (or last match), or $default when none exists.

@param array<array-key, mixed> $array
@param null|callable(mixed, array-key): bool $callback
```

## Omegaalfa\Utils\Cli\Application

[Fonte](../../src/Cli/Application.php).

### `__construct(string $name = 'Console', string $version = '1.0.0')`

### `command(string $name, string $description, callable $handler): Omegaalfa\Utils\Cli\Application`

```text
@param callable(Input, Output): int $handler
```

### `run(?array $argv = NULL, ?Omegaalfa\Utils\Cli\Output $output = NULL): int`

```text
@param list<string>|null $argv
```

## Omegaalfa\Utils\Cli\Input

[Fonte](../../src/Cli/Input.php).

### `__construct(array $tokens)`

```text
@param list<string> $tokens
```

### `argument(int $index, ?string $default = NULL): ?string`

### `arguments(): array`

```text
@return list<string>
```

### `option(string $name, string|bool|null $default = NULL): string|bool|null`

### `hasOption(string $name): bool`

### `options(): array`

```text
@return array<string, string|bool>
```

## Omegaalfa\Utils\Cli\Output

[Fonte](../../src/Cli/Output.php).

### `__construct(mixed $stdout = NULL, mixed $stderr = NULL, mixed $stdin = NULL, ?bool $colors = NULL)`

### `write(string $text): void`

### `writeln(string $text = ''): void`

### `error(string $text): void`

### `success(string $text): void`

### `style(string $text, string $color): string`

### `ask(string $question, ?string $default = NULL): ?string`

### `table(array $headers, array $rows): void`

```text
@param list<string> $headers
@param list<list<string|int|float|bool|null>> $rows
```

## Omegaalfa\Utils\Cli\ProgressBar

[Fonte](../../src/Cli/ProgressBar.php).

### `__construct(Omegaalfa\Utils\Cli\Output $output, int $max, int $width = 30)`

```text
@param Output $output Destination of every redraw (stdout, stderr or a memory stream).
@param int $max Total number of steps; must be at least one.
@param int $width Bar width in characters; must be at least one.

@throws InvalidArgumentException When the maximum or width is not positive.
```

### `start(): void`

### `advance(int $step = 1): void`

```text
Advances the bar by the given number of steps and redraws it.

@throws InvalidArgumentException When the step is negative.
```

### `finish(): void`

### `current(): int`

## Omegaalfa\Utils\Clock\Clock

[Fonte](../../src/Clock/Clock.php).

### `now(): DateTimeImmutable`

## Omegaalfa\Utils\Clock\FrozenClock

[Fonte](../../src/Clock/FrozenClock.php).

### `__construct(DateTimeImmutable $instant)`

### `now(): DateTimeImmutable`

## Omegaalfa\Utils\Clock\OffsetClock

[Fonte](../../src/Clock/OffsetClock.php).

### `__construct(Omegaalfa\Utils\Clock\Clock $clock, DateInterval $offset)`

### `now(): DateTimeImmutable`

## Omegaalfa\Utils\Clock\SystemClock

[Fonte](../../src/Clock/SystemClock.php).

### `now(): DateTimeImmutable`

## Omegaalfa\Utils\Debug\Debug

[Fonte](../../src/Debug/Debug.php).

### `static dump(mixed ...$values): void`

### `static ss(mixed ...$values): void`

### `static dd(mixed ...$values): never`

## Omegaalfa\Utils\Dto\DataTransferObject

[Fonte](../../src/Dto/DataTransferObject.php).

### `static fromArray(array $data): static`

```text
@param array<string, mixed> $data
```

### `toArray(): array`

```text
Retorna propriedades não estáticas inicializadas visíveis ao ReflectionObject.
Inclui privadas da classe concreta e públicas/protegidas herdadas; privadas
ancestrais são omitidas. A exportação é rasa e não protege segredos.

@return array<string, mixed>
@throws \ReflectionException
```

### `with(array $changes): static`

```text
@param array<string, mixed> $changes
@throws \ReflectionException
```

### `jsonSerialize(): array`

```text
@return array<string, mixed>
@throws \ReflectionException
```

## Omegaalfa\Utils\EnvLoader\EnvLoader

[Fonte](../../src/EnvLoader/EnvLoader.php).

### `static load(?string $path = NULL, bool $required = false, bool $overwrite = false, bool $strictPermissions = false): void`

```text
Loads each successfully processed canonical file at most once per process.

overwrite allows replacing existing variables on the first load; it does
not bypass the loaded-file cache, reload edits, or restore changed values.
A file is cached even when all variables were skipped without overwrite.

@param string|null $path
@param bool $required
@param bool $overwrite
@param bool $strictPermissions
@return void
```

### `static has(string $key): bool`

```text
Returns true only when a scalar value is actually resolvable for the key.

Empty strings count as present: get() returns them without using its
default, but require() rejects them. This is not a non-empty check.
The current scalar value can be read by get(); it may change later.

@param string $key
@return bool
```

### `static get(string $key, ?string $default = NULL): ?string`

```text
@param string $key
@param string|null $default
@return string|null
```

### `static require(string $key): string`

```text
Returns a scalar value as a string, rejecting missing or empty strings.
Accepts '0' and whitespace without trimming; false is stringified as '0'.

@param string $key
@return string
@throws InvalidArgumentException For an invalid key.
@throws RuntimeException For missing, empty, or non-scalar values.
```

### `static getInt(string $key, ?int $default = NULL): ?int`

```text
@param string $key
@param int|null $default
@return int|null
```

### `static getBool(string $key, ?bool $default = NULL): ?bool`

```text
@param string $key
@param bool|null $default
@return bool|null
```

## Omegaalfa\Utils\Filesystem\Filesystem

[Fonte](../../src/Filesystem/Filesystem.php).

### `__construct(?string $root = NULL)`

### `getRoot(): string`

### `exists(string $path): bool`

```text
Checks an entry inside the root, including a final broken/external symlink.
Parent symlinks must resolve inside the root; final links are not followed.

@throws RuntimeException For an escaping or unresolvable parent path.
```

### `read(string $path): string`

### `write(string $path, string $contents, int $permissions = 420, bool $atomic = true): void`

### `createDirectory(string $path, int $permissions = 493, bool $recursive = true): void`

### `copy(string $source, string $destination, bool $overwrite = false): void`

```text
Copies a file and applies its permission bits (0777 mask) after copying.
This is not atomic: copy/chmod failure can leave a partial or complete
destination. No permission-window or crash-durability guarantee is made.
```

### `move(string $source, string $destination, bool $overwrite = false): void`

```text
Tries rename first. Overwrite fallback backs up the destination and attempts
rollback if moving the source fails. Fallback is not atomic; failed rollback
leaves the old destination in a .omega-move-* backup for manual recovery.
Cleanup failure may throw after the move has completed. No fsync guarantee.
```

### `delete(string $path): void`

```text
Unlinks a file or final symlink without following its destination.
Parent traversal is confined, including when the final entry is missing.
```

### `files(string $directory = '.', bool $recursive = false): array`

```text
Lists regular files with resolvable in-root targets; skips external/broken
symlinks and does not recurse through directory symlinks.

@return list<string>
```

### `find(string $pattern, array $filters = array ( )): array`

```text
Returns every file under the root whose basename matches a glob-like
pattern (`*` and `?` wildcards) and accepted by every filter.
External/broken symlinks are excluded before callbacks; directory symlinks
are not traversed. Path checks cannot eliminate concurrent TOCTOU changes.

@param string $pattern Glob-like pattern applied to each file basename.
@param array<array-key, mixed> $filters List of callables receiving each candidate SplFileInfo.
@return list<string> Root-relative paths using forward slashes, in sort order.
```

### `deleteRecursive(string $path, bool $force = false): bool`

```text
Deletes a file, symbolic link or directory tree and reports whether
anything was removed. Directories are only emptied when $force is true,
and symbolic links are always unlinked without following them.
Parent traversal must resolve inside the root, even for missing entries.
```

### `size(string $path): int`

### `lastModified(string $path): int`

### `permissions(string $path): int`

### `changePermissions(string $path, int $permissions): void`

### `stream(string $path, string $mode = 'rb'): Omegaalfa\Utils\Stream\Stream`


### `iterate(string $directory = '.', bool $recursive = false): Generator`

```text
Yields root-relative regular-file paths in filesystem discovery order.
Validation and I/O start on the first advance, not when obtaining the generator.
No result array is built. A suspended generator retains its iterators until
resumed, exhausted, or destroyed; break alone does not close a retained generator.

@return Generator<int, string> Sequential keys and forward-slash paths; not sorted.
```

### `findIterator(string $pattern, array $filters = []): Generator`

```text
Yields matching paths recursively from the root in discovery order.
Pattern/filter validation is deferred until the first advance. Callbacks
receive SplFileInfo only after confinement, file-type and basename checks.
Filter order, truthiness and exceptions follow find(). No snapshot is taken.

@param array<array-key, mixed> $filters Callables receiving each candidate SplFileInfo.
@return Generator<int, string> Sequential keys and forward-slash paths; not sorted.
```

## Omegaalfa\Utils\Hasher\Hasher

[Fonte](../../src/Hasher/Hasher.php).

### `static passwordHash(string $password, string $algorithm = Omegaalfa\Utils\Hasher\PASSWORD_DEFAULT, array $options = array ( )): string`

```text
Hashes a password using the selected native algorithm.

@param string $algorithm A constant such as {@see PASSWORD_DEFAULT} or {@see PASSWORD_ARGON2ID}.
@param array<string, mixed> $options Algorithm options (for example `cost`, `memory_cost`, `time_cost`, `threads`).

@throws InvalidArgumentException When the algorithm is not supported by this PHP build.
```

### `static passwordVerify(string $password, string $hash): bool`

### `static passwordNeedsRehash(string $hash, string $algorithm = Omegaalfa\Utils\Hasher\PASSWORD_DEFAULT, array $options = array ( )): bool`

```text
Reports whether a stored hash must be regenerated after a parameter change.

@param array<string, mixed> $options Algorithm options previously used to produce the hash.

@throws InvalidArgumentException When the algorithm is not supported by this PHP build.
```

### `static hmac(string $payload, string $key, string $algorithm = 'sha256', bool $raw = false): string`

```text
Produces an HMAC signature for a payload using the exact key bytes, including NUL.

@param string $algorithm Any algorithm listed by {@see hash_hmac_algos()}.
@param bool $raw When true, returns raw binary instead of hexadecimal text.

@throws InvalidArgumentException When the key is empty or the algorithm is unsupported.
```

### `static hmacVerify(string $payload, string $key, string $signature, string $algorithm = 'sha256', bool $raw = false): bool`

```text
Verifies an HMAC signature using a constant-time comparison and binary-safe keys.

@throws InvalidArgumentException When the key is empty or the algorithm is unsupported.
```

### `static equals(string $known, string $given): bool`

```text
Compares two strings without leaking timing information about the contents.

@param string $known The expected value (for example a stored signature).
@param string $given The user-supplied value being validated.
```


## Omegaalfa\Utils\Helpers\LatinText

[Fonte](../../src/Helpers/LatinText.php) — **interno, sem compromisso de API pública**.

### `static transliterate(string $value): string`

## Omegaalfa\Utils\Identifier\Ulid

[Fonte](../../src/Identifier/Ulid.php).

### `static generate(?int $timestampMilliseconds = NULL): string`

### `static isValid(string $ulid): bool`

### `static timestamp(string $ulid): int`

## Omegaalfa\Utils\Identifier\Uuid

[Fonte](../../src/Identifier/Uuid.php).

### `static v7(?int $timestampMilliseconds = NULL): string`

### `static isValid(string $uuid): bool`

### `static timestamp(string $uuid): int`

## Omegaalfa\Utils\Json\Json

[Fonte](../../src/Json/Json.php).

### `static encode(mixed $value, int $flags = 0): string`

```text
Encodes a value as JSON, throwing on unsupported structures.

@param int $flags Any {@see json_encode} flags except {@see JSON_THROW_ON_ERROR}, which is always enabled.

@throws JsonException When the value cannot be encoded.
```

### `static decode(string $json, bool $associative = true): mixed`

```text
Decodes a JSON document, throwing on malformed input.

@param bool $associative When true, objects are decoded as associative arrays.

@throws JsonException When the payload is not valid JSON.
```

### `static isValid(string $json): bool`

## Omegaalfa\Utils\LazyObject\LazyObject

[Fonte](../../src/LazyObject/LazyObject.php).

### `static proxy(object|string $class, Closure $factory, int $options = 0): object`

```text
Creates a PHP native lazy proxy.

@template T of object
@param class-string<T>|T $class
@param Closure(T): object $factory
@return T
@throws InvalidArgumentException If the class cannot be reflected or is structurally unsupported.
@throws Error If the PHP engine rejects the proxy class or factory result.
@throws ReflectionException If the PHP engine rejects the supplied options.
```

### `static ghost(object|string $class, Closure $initializer, int $options = 0): object`

```text
Creates a PHP native lazy ghost.

@template T of object
@param class-string<T>|T $class
@param Closure(T): void $initializer
@return T
@throws InvalidArgumentException If the class cannot be reflected or is structurally unsupported.
@throws Error If the PHP engine rejects the ghost class.
@throws ReflectionException If the PHP engine rejects the supplied options.
```

## Omegaalfa\Utils\Lock\FileLock

[Fonte](../../src/Lock/FileLock.php).

### `__construct(string $name, string $path)`

```text
@param string $name
@param string $path
```

### `__destruct()`

### `acquire(bool $blocking = false): bool`

```text
@param bool $blocking
@return bool
```

### `release(): void`

```text
@return void
```

### `isAcquired(): bool`

```text
@return bool
```

## Omegaalfa\Utils\Lock\LockFactory

[Fonte](../../src/Lock/LockFactory.php).

### `__construct(?string $directory = NULL)`

```text
@param string|null $directory
```

### `create(string $name): Omegaalfa\Utils\Lock\LockInterface`

```text
@param string $name
@return LockInterface
```

### `getDirectory(): string`

```text
@return string
```

## Omegaalfa\Utils\Lock\LockInterface

[Fonte](../../src/Lock/LockInterface.php).

### `acquire(bool $blocking = false): bool`

### `release(): void`

### `isAcquired(): bool`

## Omegaalfa\Utils\Process\Process

[Fonte](../../src/Process/Process.php).

### `static run(array $command, ?float $timeoutSeconds = 60.0, ?string $workingDirectory = NULL, ?int $maxOutputBytes = NULL): Omegaalfa\Utils\Process\ProcessResult`

```text
Runs a command, optionally terminating the direct child after a timeout.

Library error messages omit the executable and arguments. Results retain
the full command and unredacted output; traces may still contain arguments.
Output capture is unlimited unless maxOutputBytes is set. Temporary files
consume disk and completed output is materialized in memory. Polling limits
can overshoot; terminating the direct child does not kill its descendants.

@param list<string> $command The program followed by its arguments; never interpreted by a shell.
@param null|float $timeoutSeconds Maximum wall-clock time in seconds, or null to wait indefinitely.
@param null|string $workingDirectory Directory to run in; defaults to the current working directory.
@param null|int $maxOutputBytes Optional per-stream output limit.

@throws InvalidArgumentException When the command, timeout or working directory is invalid.
@throws ProcessTimedOutException When the timeout triggers direct-child termination.
@throws RuntimeException When the process cannot be started or its output cannot be read.
```

## Omegaalfa\Utils\Process\ProcessResult

[Fonte](../../src/Process/ProcessResult.php).

### `__construct(array $command, string $stdout, string $stderr, int $exitCode)`

```text
@param list<string> $command The argv-style command that was executed.
@param string $stdout Captured standard output.
@param string $stderr Captured standard error output.
@param int $exitCode The process exit code.
```

### `command(): array`

```text
Returns the argv-style command that produced this result.

@return list<string>
```

### `ok(): bool`

### `successful(): bool`

### `exitCode(): int`

### `stdout(): string`

### `stderr(): string`

## Omegaalfa\Utils\Process\ProcessTimedOutException

[Fonte](../../src/Process/ProcessTimedOutException.php).

## Omegaalfa\Utils\Profiler\Measurement

[Fonte](../../src/Profiler/Measurement.php).

Propriedades públicas:

```text
readonly string $name
readonly int $durationNanoseconds
readonly int $memoryDeltaBytes
```

### `__construct(string $name, int $durationNanoseconds, int $memoryDeltaBytes)`

### `durationMilliseconds(): float`

## Omegaalfa\Utils\Profiler\ProfileEntry

[Fonte](../../src/Profiler/ProfileEntry.php).

Propriedades públicas:

```text
readonly string $name
readonly int $calls
readonly int $totalDurationNanoseconds
readonly int $minimumDurationNanoseconds
readonly int $maximumDurationNanoseconds
readonly int $totalMemoryDeltaBytes
```

### `__construct(string $name, int $calls, int $totalDurationNanoseconds, int $minimumDurationNanoseconds, int $maximumDurationNanoseconds, int $totalMemoryDeltaBytes)`

### `totalDurationMilliseconds(): float`

### `averageDurationNanoseconds(): float`

### `averageDurationMilliseconds(): float`

## Omegaalfa\Utils\Profiler\Profiler

[Fonte](../../src/Profiler/Profiler.php).

### `start(string $name): void`

### `stop(string $name): Omegaalfa\Utils\Profiler\Measurement`

### `measure(string $name, callable $operation): mixed`

```text
@template TResult
@param callable(): TResult $operation
@return TResult
@throws Throwable
```

### `isActive(string $name): bool`

### `get(string $name): ?Omegaalfa\Utils\Profiler\ProfileEntry`

### `all(): array`

```text
@return array<string, ProfileEntry>
```

### `slowest(int $limit = 10): array`

```text
Returns entries ordered by total measured duration, descending.

@return list<ProfileEntry>
```

### `reset(): void`

## Omegaalfa\Utils\RateLimiter\FileRateLimiter

[Fonte](../../src/RateLimiter/FileRateLimiter.php).

### `__construct(string $directory, int $maxAttempts = 60, int $decaySeconds = 60)`

```text
@param string $directory Existing or creatable directory that stores one file per key.
@param int $maxAttempts Maximum attempts allowed per window.
@param int $decaySeconds Window length in seconds.

@throws InvalidArgumentException When the directory or limits are invalid.
@throws RuntimeException When the directory cannot be created or resolved.
```

### `attempt(string $key, ?callable $callback = NULL): bool`

```text
Records one attempt and reports whether it is within the configured limit.

The optional callback runs only when the attempt is allowed. A rejected
attempt does not consume budget and does not invoke the callback.

@param null|callable(): void $callback

@throws InvalidArgumentException When the key is invalid.
@throws RuntimeException When the limiter storage cannot be read or written.
```

### `tooManyAttempts(string $key, int $maxAttempts, int $decaySeconds): bool`

```text
Reports whether the key already reached a custom limit without recording an attempt.

The check is read-only: it never prunes stored timestamps, so it is safe
to call with a window different from the one configured for {@see self::attempt()}.

@throws InvalidArgumentException When the key or limits are invalid.
@throws RuntimeException When the limiter storage cannot be read.
```

### `remaining(string $key): int`

```text
Returns how many attempts are still available in the configured window.
An absent key returns the full budget without creating a file. Existing
storage is pruned and rewritten under the same exclusive lock as attempt().

@throws InvalidArgumentException When the key is invalid.
@throws RuntimeException When the limiter storage cannot be read.
```

### `reset(string $key): void`

```text
Clears every stored attempt for the given key.
An absent key is a no-op. Existing files are validated and written as []
under an exclusive lock, never unlinked or replaced with a different inode.

@throws InvalidArgumentException When the key is invalid.
@throws RuntimeException When the limiter storage cannot be written.
```


## Omegaalfa\Utils\Retry\Retry

[Fonte](../../src/Retry/Retry.php).

### `static attempt(callable $operation, int $attempts = 3, int $delayMilliseconds = 0, float $multiplier = 2.0, bool $jitter = false, array $retryOn = array ( 0 => 'Throwable', ), ?callable $shouldRetry = NULL, ?callable $onFailure = NULL, int $maxDelayMilliseconds = 60000, ?callable $sleeper = NULL): mixed`

```text
Retries Throwable by default, including Error and TypeError.
Use retryOn: [\Exception::class] to exclude Error subclasses.

@template TResult
@param callable(): TResult $operation
@param list<string> $retryOn
@param null|callable(Throwable, int): bool $shouldRetry
@param null|callable(Throwable, int, bool): void $onFailure
@param null|callable(int): void $sleeper Receives the delay in milliseconds; defaults to {@see usleep()}.
@return TResult
@throws Throwable
```


## Omegaalfa\Utils\ScriptRunner\Script

[Fonte](../../src/ScriptRunner/Script.php).

Propriedades públicas:

```text
readonly string $path
readonly string $relativePath
```

### `__construct(string $path, string $relativePath)`

### `name(): string`

### `hasSameIdentity(string $path): bool`

## Omegaalfa\Utils\ScriptRunner\ScriptExecutionResult

[Fonte](../../src/ScriptRunner/ScriptExecutionResult.php).

Propriedades públicas:

```text
readonly Omegaalfa\Utils\ScriptRunner\Script $script
readonly string $stdout
readonly string $stderr
readonly int $exitCode
```

### `__construct(Omegaalfa\Utils\ScriptRunner\Script $script, string $stdout, string $stderr, int $exitCode)`

```text
@param Script $script
@param string $stdout
@param string $stderr
@param int $exitCode
```

## Omegaalfa\Utils\ScriptRunner\ScriptExecutor

[Fonte](../../src/ScriptRunner/ScriptExecutor.php).

### `__construct(array $allowedDirectories, string $phpBinary = Omegaalfa\Utils\ScriptRunner\PHP_BINARY)`

```text
@param list<string> $allowedDirectories
```

### `execute(Omegaalfa\Utils\ScriptRunner\Script $script): Omegaalfa\Utils\ScriptRunner\ScriptExecutionResult`

## Omegaalfa\Utils\ScriptRunner\ScriptFinder

[Fonte](../../src/ScriptRunner/ScriptFinder.php).

### `__construct(array $directories)`

```text
@param list<string> $directories
```

### `roots(): array`

```text
@return list<array{name: string, path: string}>
```

### `entries(string $directory): array`

```text
@return array{
    directories: list<array{name: string, path: string}>,
    scripts: list<Script>
}
```

### `hasScripts(): bool`

```text
@return bool
```

### `allowedDirectories(): array`

```text
@return list<string>
```

## Omegaalfa\Utils\ScriptRunner\ScriptRunner

[Fonte](../../src/ScriptRunner/ScriptRunner.php).

### `__construct(array $directories, string $phpBinary = Omegaalfa\Utils\ScriptRunner\PHP_BINARY, ?Omegaalfa\Utils\ScriptRunner\Terminal $terminal = NULL)`

```text
@param list<string> $directories
```

### `run(): void`

```text
@return void
```

## Omegaalfa\Utils\ScriptRunner\Terminal

[Fonte](../../src/ScriptRunner/Terminal.php).

### `__construct(mixed $input = NULL, mixed $output = NULL, mixed $error = NULL)`

```text
@param resource|null $input @param resource|null $output @param resource|null $error
```

### `clear(): void`

```text
@return void
```

### `title(string $title): void`

```text
@param string $title
@return void
```

### `write(string $text): void`

```text
@param string $text
@return void
```

### `writeln(string $text = ''): void`

```text
@param string $text
@return void
```

### `error(string $text): void`

```text
@param string $text
@return void
```

### `read(): ?string`

```text
@return string|null
```

## Omegaalfa\Utils\ScriptRunner\TerminalMenu

[Fonte](../../src/ScriptRunner/TerminalMenu.php).

### `__construct(Omegaalfa\Utils\ScriptRunner\Terminal $terminal)`

```text
@param Terminal $terminal
```

### `choose(string $title, array $items, string $zeroLabel): int`

```text
@param list<string> $items
```

## Omegaalfa\Utils\Session\Session

[Fonte](../../src/Session/Session.php).

### `__construct(bool $autoStart = true, array $cookieOptions = array ( ))`

```text
@param array<string, mixed> $cookieOptions
```

### `static instance(): Omegaalfa\Utils\Session\Session`

```text
@return self
```

### `start(array $cookieOptions = array ( )): void`

```text
Starts with the existing PHP session.use_strict_mode setting unchanged.
Configure strict mode before session start (including constructor autostart).
Cookie options do not configure PHP session INI directives.

@param array<string, mixed> $cookieOptions
```

### `regenerate(bool $deleteOldSession = true): void`

```text
@param bool $deleteOldSession
@return void
```

### `set(string $key, mixed $value): void`

```text
@param string $key
@param mixed $value
@return void
```

### `get(string $key, mixed $default = NULL): mixed`

```text
@param string $key
@param mixed|null $default
@return mixed
```

### `has(string $key): bool`

```text
@param string $key
@return bool
```

### `delete(string $key): void`

```text
@param string $key
@return void
```

### `pull(string $key, mixed $default = NULL): mixed`

```text
@param string $key
@param mixed|null $default
@return mixed
```

### `clear(): void`

```text
@return void
```

### `getAll(): array`

```text
@return array<array-key, mixed>
```

### `all(): array`

```text
@return array<array-key, mixed>
```

### `close(): void`

### `destroy(): void`


## Omegaalfa\Utils\Str\Str

[Fonte](../../src/Str/Str.php).

### `static contains(string $haystack, string $needle): bool`

```text
@param string $haystack
@param string $needle
@return bool
```

### `static startsWith(string $haystack, string $needle): bool`

```text
@param string $haystack
@param string $needle
@return bool
```

### `static endsWith(string $haystack, string $needle): bool`

```text
@param string $haystack
@param string $needle
@return bool
```

### `static slugify(string $text, string $divider = '-'): string`

```text
@param string $text
@param string $divider
@return string
```

### `static truncate(string $text, int $length, string $append = '...'): string`

```text
@param string $text
@param int $length
@param string $append
@return string
```

### `static random(int $length = 16): string`

```text
@param int $length
@return string
@throws \Random\RandomException
```

### `static mask(string $string, string $character, int $index, ?int $length = NULL): string`

```text
@param string $string
@param string $character
@param int $index
@param int|null $length
@return string
```

### `static maskUtf8(string $string, string $character, int $index, ?int $length = NULL): string`

## Omegaalfa\Utils\Stream\Stream

[Fonte](../../src/Stream/Stream.php).

### `__construct(mixed $resource = 'php://temp', string $mode = 'r+b')`

```text
@param mixed $resource
@param string $mode
```

### `__destruct()`

### `__toString(): string`

```text
@return string
```

### `attach(mixed $resource, string $mode = 'r+b'): void`

```text
@param mixed $resource
@param string $mode
@return void
```

### `getResource()`

```text
@return resource
```

### `detach()`

```text
@return resource|null
```

### `close(): void`

```text
@return void
```

### `getSize(): ?int`

```text
@return int|null
```

### `tell(): int`

```text
@return int
```

### `eof(): bool`

```text
@return bool
```

### `isSeekable(): bool`

```text
@return bool
```

### `seek(int $offset, int $whence = Omegaalfa\Utils\Stream\SEEK_SET): void`

```text
@param int $offset
@param int $whence
@return void
```

### `rewind(): void`

```text
@return void
```

### `isWritable(): bool`

```text
Reports writability from stream mode metadata; an empty mode is not writable.

@return bool
```

### `write(string $data): int`

```text
@param string $data
@return int
```

### `copyTo(Omegaalfa\Utils\Stream\Stream $out, int $bufferSize = 8192): int`

```text
Copies the remaining readable bytes into another stream and returns the
number of bytes written to the destination.
Completes partial writes. An empty read is successful only at EOF;
otherwise throws immediately without retrying or waiting for readiness.
Bytes already copied remain in the destination on failure; no rollback.

@param Stream $out
@param int $bufferSize
@return int
@throws InvalidArgumentException For invalid buffer size or copying onto itself.
@throws RuntimeException For I/O failure or an empty read before EOF.
```

### `isReadable(): bool`

```text
@return bool
```

### `read(int $length): string`

```text
@param int $length
@return string
```

### `getContents(): string`

```text
@return string
```

### `getMetadata(?string $key = NULL): mixed`

```text
@return array<string, mixed>|mixed|null
```

### `lines(bool $rewind = true): Generator`

```text
@return Generator<int, string>
```

### `csvRows(string $separator = ',', string $enclosure = '"', string $escape = '', bool $rewind = true): Generator`

```text
@return Generator<int, list<string|null>>
```

### `countLines(): int`

```text
@return int
```

## Helpers globais opt-in

Carregue helpers/functions.php ou helpers/debug.php explicitamente (caminho dentro do pacote instalado). Cada nome é definido somente se ainda não existir. Veja o [guia dos helpers](modules/helpers.md).

```text
removerAcentos(string $string): string
slugify(string $string): string
normalizarEspacos(string $string): string
filter_validate_int(int|string $value): ?int
filter_validate_float(int|float|string $value): ?float
filter_validate_email(string $email): ?string
filter_validate_sql(string $identifier): ?string
timestamp(string $timezone = 'America/Sao_Paulo'): string
arrayToJson(array $array, bool $throw = false): ?string
jsonToArray(string $json, bool $throw = false): ?array
dump_debug(mixed ...$values): void
ss(mixed ...$values): void
dd(mixed ...$values): never
```
