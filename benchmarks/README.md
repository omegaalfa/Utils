# Benchmarks

[English](README.md) | [Português (Brasil)](../docs/pt-BR/benchmarks/README.md)

## Controlled final matrix

Run `bash benchmarks/run-matrix.sh` from the repository root without concurrent
load. Docker and the local FrankenPHP Bookworm images for PHP 8.4/8.5/8.6 are
required. The script resolves each tag to an immutable image ID and preserves
`inspect` data in `results/`. Run `php benchmarks/summarize.php` to print the
summary to stdout.

Shared conditions: CPUs 0–3, four-CPU quota, 512 MiB RAM with no additional
swap, 128 PIDs, network disabled, 128 MiB tmpfs at `/tmp`, read-only repository,
CLI `php -n`, Xdebug unloaded, CLI OPcache and JIT disabled. Compiled extensions
inherent to each version differ and are recorded in JSON. Extension-specific
APIs are not exercised. Images share a base family but are not identical builds.
The host shares pre-existing services and has no thermal/turbo control; do not
interpret small differences as speedups.

`run.php` performs three rounds, five warmups, and 30 samples per case, including
16 MiB in addition to the original three sizes. It preserves sorted timing
samples. Memory is incremental/retained PHP allocation, not RSS; Process excludes
child memory. Callbacks and clock resolution especially affect sub-microsecond
calls. Process also invokes `php -n` for its child. Constant-size controls do
not measure byte scalability: Arr uses a fixed path, EnvLoader uses `getInt`
(not parsing/loading), and Identifier/absent RateLimiter/Process use fixed loads.

`concurrency.php` uses proc_open and a stdin barrier with 1/2/4 workers,
one warmup round, and five measured rounds. Each round resets state:

- shared: 200 attempts per worker on the same key, limit 10000.
- sharded: 200 attempts per worker on separate keys.
- limited: 200 attempts per worker on the same key, limit 50; checks 50 acceptances.
- query: 200 queries per worker against a key with 256 fixed hits.
- read/copy: 30 reads/copies of 1 MiB per worker.

Accepted counts and shared-key persisted counts are checked. A 600-second
window prevents expiry. Shared combines contention with growth from 200 to
400/800 hits; limited and query keep cardinality fixed. Worker startup is outside
measurement. Throughput uses the longest measured worker interval (scheduling
skew remains). p95 aggregates operations within a round; peak is the largest
incremental allocation per worker. The summary takes the median of each metric
across rounds; the median of p95 values is not a global p95. Complete JSONs
retain throughput, memory, and metadata. Warm cache and tmpfs do not represent
cold or durable disk.

Native JSON uses the same flags, depth, and associative return as the helper.
Native file reading is a cost reference and omits Filesystem API confinement
guards. Stream copies to `/dev/null` and is not equivalent to materializing a
string. The Process measurement includes starting PHP and polling configuration.
Limitations, repetitions, medians, and p95 are documented in
[`results/SUMMARY.md`](results/SUMMARY.md).

The result JSONs contain raw samples and container metadata; they are generated
artifacts and are intentionally ignored by Git and Composer archives. The
Markdown summary contains the retained comparative results.

## Exploratory run history (superseded by the matrix above)

Run sequentially, without Infection or other concurrent workloads:

```sh
XDEBUG_MODE=off php benchmarks/run.php > /tmp/omega-benchmark.json
docker run --rm -e XDEBUG_MODE=off -v "$PWD:/app" -w /app omegaalfa-httpclient-php84 php benchmarks/run.php
docker run --rm -e XDEBUG_MODE=off -v "$PWD:/app" -w /app omegaalfa-httpclient-php85 php benchmarks/run.php
```

The runner creates its own temporary root and measures 1 KiB, 64 KiB, and 1 MiB,
with five warmups and 30 samples per case. Median uses the center positions;
p95 uses nearest rank (position 29). Throughput is operations per second.
Retained memory includes the result; peak is relative to the start of each
sample. Fixtures are prepared outside the measurement. Process, Identifier,
EnvLoader, and RateLimiter repeat fixed data at each size as controls; this does
not claim byte scalability for those cases. Files are read from warm cache.

Native JSON uses the same flags, depth, and associative return as the helper.
Native reads are a cost reference and do not include Filesystem API confinement
guards. Stream copy is not string materialization; Process includes child PHP
startup and polling. Direct API cases are not substitutes for application or
end-to-end benchmarks.

The exploratory round does not measure contention or concurrency. Comparing
host PHP 8.6 with PHP 8.4/8.5 containers supports exploratory observations only:
environments, extensions, and executables are not equivalent. Do not infer
cross-version speedups from these initial results.
