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

## Lazy Filesystem Traversal matrix

The traversal benchmark uses the current checkout, including uncommitted feature
changes. Source hashes and immutable Docker image IDs are retained with raw data.
It does not modify production code or run mutation testing.

```sh
python3 benchmarks/traversal-matrix.py --prepare-only
python3 benchmarks/traversal-matrix.py --skip-prepare
python3 -m venv ../utils-audit/traversal-plot-env
../utils-audit/traversal-plot-env/bin/pip install matplotlib==3.11.2
../utils-audit/traversal-plot-env/bin/python benchmarks/traversal-summary.py
```

Python and matplotlib are benchmark/reporting tools, not package runtime
requirements. Run from the repository root. Docker must already contain
`dunglas/frankenphp:1-php8.4-bookworm`, `1-php8.5-bookworm`, and
`1-php8.6-bookworm`. Do not run other benchmarks, tests, Infection, or fixture
creation concurrently with measurements. The matrix refuses to overwrite raw
results: archive previous raw files before a new run. `--versions 8.4` can select
one runtime; do not change conditions between runtimes.

Fixtures default to `../utils-audit/traversal-fixtures/`, outside the repository.
Preparation checks available bytes and inodes with conservative safety margins
before creating 2,222,000 empty files. Files have deterministic bucket/index names
and mode 0600. Flat fixtures use one directory; tree fixtures use groups of 1000
files under `dNNNN` directories. Counts are 1k/10k/100k/1M per layout. Preparation
and cleanup are outside measurement. Existing complete fixtures can be reused;
partial fixtures cause an error. Do not place them on a small tmpfs. Retain or
remove this dedicated fixture directory explicitly after use.

Each runtime uses the same disk-backed read-only fixtures and repository, CPUs
0–3, a four-CPU quota, 512 MiB container RAM with no extra swap, 128 PIDs, network
disabled, and a 128 MiB tmpfs for temporary files only. Each sample starts a fresh
`php -n` process with CLI OPcache/PHP JIT disabled and 448 MiB PHP memory limit.
Xdebug must be unloaded. Controller metadata and per-sample metadata are distinct;
the controller's INI memory limit is not the child limit. OS page/inode caches
are not flushed or pinned. A warmup does not guarantee a fully warm cache,
especially with 1M files under the container memory cap. Kernel caching and
allocator state are not PHP incremental memory. No thermal/turbo control or host-service isolation is claimed.

Ten implementations are compared: scandir sorted/unsorted, glob, DirectoryIterator,
FilesystemIterator, opendir/readdir, and the four Filesystem methods. Native
adapters perform equivalent realpath/root/file checks and basename filtering,
so their timing includes those guards. glob uses glob('*') for traversal; this
is not a benchmark of pushing patterns into glob(pattern). Dotfiles and symlinks
are absent from the corpus; raw glob differs for those inputs. scandir/glob sort
per directory; only files/find and the explicit sorted controls guarantee global
SORT_STRING order in general. No claim of pure native-call overhead is made.

The full cross-product includes 1%/10%/100% matches and full/10/100/1000-result
consumption for every volume/layout/backend/runtime. A limit larger than the
available matches means exhaustion, not early termination. Additional full-scan
controls collect and SORT_STRING-sort iterate/findIterator to compare the same
ordered contract as files/find. Unordered discovery-prefix results can differ
from sorted prefixes; they are not interchangeable ordered queries.

There is one discarded warmup and 10 isolated measured samples for 1k/10k or
five for 100k/1M per case. Rounds rotate case order. Median, nearest-rank p95,
first-result latency, yielded-results/second, incremental PHP peak, and retained
allocation after generator cleanup are recorded. p95 equals the maximum with
both sample counts; it is a coarse tail estimate. Startup/bootstrap is excluded.
Results are checked for exact fixture-derived paths/names, duplicates, match
membership, count and full-scan checksum. This common validation is timed; its
N/8-byte bitset is allocated before the memory baseline. FD counts must return
to baseline after consumption/early cleanup. Timing therefore measures verified
end-to-end traversal plus consumption, not traversal alone. No file payload is read.

`benchmarks/results/traversal-php*.json` files contain NDJSON raw samples despite
the .json suffix; image/config files are ordinary JSON. These stay ignored.
`traversal-summary.py` requires all 3024 measured cases before publishing tables
and three standalone SVG graphs into the existing EN/PT-BR summaries. Run
`--partial` for a progress count without publishing incomplete results.


The runner first measures million-file early-stop cases for the incremental
backends across all runtimes. It then completes the remaining million-file cases
and the smaller fixtures. Completed case/round keys are always reused. Before
each Docker stage, a sequential host stat pass prepares fixture metadata outside
the measured interval, without concurrent benchmark workloads. Initial PHP 8.4
samples followed fixture creation; resumed cache-preparation events are recorded
separately. No identical cache state across sessions is assumed.

The summaries include sample min–max ranges and unscaled MAD/median percentages.
Memory reduction uses (materialized peak − lazy peak) / materialized peak × 100;
the consumption ratio is materialized peak / lazy peak. Latency differences use
lazy median − materialized median. Overlapping sample ranges do not establish a
speedup or regression; separated ranges are observational, not an inferential
significance test. Graph whiskers show sample min–max ranges. Ordering and cache
conditions remain part of every comparison.

Resume after interruption with `python3 benchmarks/traversal-matrix.py --skip-prepare --resume`.
The runner backs up existing JSON, checks image/input hashes, reuses complete
samples, and warms incomplete groups again. Recorded measured rounds are not
repeated. Controller revisions are recorded in the plan; the measurement routine
and Filesystem source must remain unchanged.

The local collection was stopped at user request before the full matrix completed.
To reproduce its honest available-case summary, run the plotting environment's
Python with `benchmarks/traversal-summary.py --available`. This includes only
cases with all planned samples and marks missing cases as incomplete. It does
not relax the default full-matrix check. Raw rounds from incomplete cases remain
preserved for resume. The SVG plots mark incomplete coverage explicitly.
