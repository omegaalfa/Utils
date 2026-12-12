# What platform requirements and operational limits should I consider?

[English](OPERATIONS.md) | [Português (Brasil)](pt-BR/OPERATIONS.md)

Install with Composer and keep its platform checks enabled. The package declares
PHP >=8.4 and ext-mbstring, with no external runtime packages and no ext-intl.
The validated matrix is PHP 8.4/8.5/8.6 on 64-bit Linux; later PHP versions,
32-bit PHP, Windows, and network filesystems have not received the same
validation. Components also require the native features they use (JSON/hash/SPL,
session/filter/Reflection, CSPRNG, streams, and processes where applicable).

## Where are the trust boundaries?

| Component | Preconditions and application responsibilities |
|---|---|
| Filesystem | Use a private root without concurrent hostile writers. Path validation does not eliminate TOCTOU or provide a sandbox. Rename/rollback is not a durable transaction. |
| Stream | Validate the URI/protocol before opening it. The object takes ownership of its handle; `detach()` transfers closing responsibility. A small buffer does not limit a CSV/line size or consumer memory. |
| Process | Trust or validate the executable and arguments. Avoiding a shell does not prevent dangerous executable options. Temporary files use disk; final capture uses memory. Polling timeout/output limits are not hard OS quotas and do not control every descendant. |
| ScriptRunner | Run trusted scripts only; they inherit the user's environment and permissions. Device/inode checks do not detect in-place edits. No timeout, output quota, or sandbox is provided. |
| Lock / RateLimiter | All participants must cooperate with `flock` on the same storage. Do not replace or remove active lock files. Use private directories and clean up inactive keys outside the active workload. No distributed-lock or crash-durability guarantee. |
| RateLimiter | `attempt()` reserves quota; its callback runs outside the lock and is not rolled back on failure. `tooManyAttempts()` only observes state; `remaining()` writes/prunes. Wall-clock changes and mixed windows can affect history. |
| Session | Use a trusted save handler, start before output, configure secure cookies explicitly behind a proxy, regenerate on login, and provide your own CSRF/authorization policies. `close()` releases the lock according to the save handler. |
| EnvLoader | Use a trusted, protected `.env` file no larger than 1 MiB. On POSIX, use `strictPermissions` and mode 0600. In production, prefer variables injected by the process manager. A path is cached and is not reloaded. |
| DTO / Debug | DTO exports initialized private and protected properties too. Debug escapes HTML dump values but still exposes credentials and object internals; restrict it to development. |
| Json / Helpers | Valid JSON does not imply a valid schema. Enforce payload limits before materializing input. SQL identifier validation is not a substitute for an allowlist or binding values. |
| Identifier / Str / Hasher | Time-based IDs reveal approximate time and do not authorize access. CSPRNG needs a working native source. Do not infer security from short random strings or slugs. Password hashing needs an application-specific cost policy. |
| Retry / Profiler / Clock | Retry needs idempotency and an operation timeout; callbacks may fail. Profiler does not measure RSS or child processes; Clock uses wall time. |
| CLI / LazyObject | Handle terminal stream failures and input safely. Lazy callbacks may throw on first access and follow engine restrictions rather than providing full eager validation. |

## Which exceptions can propagate?

Native types form the first boundary (`TypeError`, `ValueError`, `Error`). The
library generally uses `InvalidArgumentException` for validation and
`RuntimeException` for I/O failures. `ProcessTimedOutException` extends
`RuntimeException`. `JsonException` follows native rules, including partial
output when requested. Exceptions from callbacks are not normalized in Retry,
Profiler, LazyObject, or RateLimiter. Application converts handler failures to
exit code 1; ScriptRunner reports failures in the terminal. Missing `@throws`
annotations are not a promise of success; see the [API reference](API_REFERENCE.md)
and module guides.

## How should I interpret the metrics?

The [reproducible results](../benchmarks/results/SUMMARY.md) describe warm-cache,
tmpfs, four CPUs, and local builds with Xdebug unloaded. Per-key contention and
history size limit RateLimiter. Stream has low incremental peak allocation
while copying chunks; `getContents()` and string conversion materialize data.
There is no general latency, throughput, or memory SLA. The measurements do not
claim cold-disk, cluster, aggregate RSS, or full `.env` parsing behavior based
on a getter benchmark. See [how to reproduce them](../benchmarks/README.md).
