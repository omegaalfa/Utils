# Changelog

## Unreleased

This entry describes the worktree consolidated during the audit phases; it does
not assign a version, tag, or publication date to unreleased changes.

### Added

- Filesystem::iterate() and findIterator() provide incremental, unsorted traversal
  with deferred validation and root-relative paths. Existing files()/find()
  preserve sorted list results through the shared SPL traversal. EN/PT-BR docs
  describe filtering, symlink confinement, live filesystem changes, and retained
  generator resource lifetimes. [Recorded traversal benchmarks](benchmarks/results/SUMMARY.md#lazy-filesystem-traversal)
  document memory, first-result latency and sample dispersion. Collection stopped
  at user request; the incomplete matrix is explicitly recorded.

### Fixes

- Hasher accepts non-empty binary HMAC keys containing NUL bytes, matching native
  hash_hmac(); empty keys remain invalid, with hex/raw signatures preserved.
- RateLimiter remaining()/reset() no longer create state files for absent keys.
  Existing-file pruning/reset retain exclusive locking and JSON-corruption errors.

- Filesystem rejects escaping/broken intermediate symlinks in existence checks
  and deletions, including missing final entries, and validates existing directory
  targets. Final symlink removal still unlinks without following its target.
  Listings exclude external/broken file links before find callbacks. EN/PT-BR
  guidance documents TOCTOU, copy permission windows, and move rollback states;
  deterministic tests cover confinement, permission preservation, and rename failures.

- Stream::copyTo() throws RuntimeException on an empty read before EOF instead
  of silently returning a truncated copy. EOF and partial-write handling remain
  unchanged; the failure leaves bytes already written in the destination and
  adds no retries or asynchronous waiting. isWritable() rejects empty mode metadata.

- Process exception messages no longer include executable/argv or working-directory
  paths. ScriptExecutor messages omit executable/script and configured root paths.
  Exception types and execution results are preserved; results, traces, and child
  diagnostics remain potentially sensitive. EN/PT-BR guidance documents unlimited
  default output capture and the limits of descendant-process termination.

- Debug escapes dumped values in non-CLI HTML output using ENT_QUOTES |
  ENT_SUBSTITUTE and UTF-8, preventing injected markup from executing. Internal
  capture buffers are cleaned on exceptions; CLI/text output stays unchanged.

- Process rejects non-finite timeouts; `null` still means wait without a time limit.
- `RateLimiter::tooManyAttempts()` checks state without creating, pruning, or
  rewriting it, using a shared lock for an existing file; `remaining()` still
  prunes and writes.
- `EnvLoader::getInt()` rejects overflow and preserves valid integers and leading zeros.
- Retry prevents overflow when converting native delays to microseconds; an
  injected sleeper still receives milliseconds.
- Session avoids configuring cookie parameters when cookies are disabled.

### Infrastructure and tests

- Composer scripts and validation for PHP 8.4/8.5/8.6; PHPStan MAX; `ext-intl`
  removed after Phase 2 validation. `ext-mbstring` remains required.
- Consolidated coverage: 95.0716%; MSI/Covered MSI: 90.3777%; zero mutation
  timeouts in the final Phase 3.3 validation.
- Reproducible serial and concurrent Phase 4 benchmarks; no production
  optimization was applied based on exploratory metrics.

### Documentation

- Session strict-mode settings remain unchanged. EN/PT-BR guidance documents
  explicit secure configuration and local PHP 8.4/8.5/8.6 files-handler checks.
- Retry retains Throwable by default; Exception-only filtering is documented
  and tested as an opt-in alternative that does not retry Error subclasses.

- EnvLoader PHPDocs now distinguish scalar presence (`has()`) from non-empty
  required values (`require()`). EN/PT-BR guides clarify that `overwrite: true`
  does not bypass the per-process canonical-file cache, including variables
  skipped on the first load. Regression tests preserve these existing contracts;
  runtime behavior and public signatures are unchanged.

- DTO contract validation covers private/protected serialization, inherited
  private omissions, non-promoted/derived properties, uninitialized readonly
  state, and native constructor errors. PHPDocs and EN/PT-BR guidance clarify
  these existing behaviors; no serialization or exception contract changed.

- Public API signatures, complete module examples, installation requirements,
  and security/operational limitations aligned with the current code.
- Partial JSON behavior documented according to native flag precedence;
  Process continues to reject empty arguments; UUID/ULID document their 48-bit
  and 64-bit ranges.
- Contribution guidance and quality gates explain when mutation results can be reused.

No release history was reconstructed without evidence of published tags or releases.

[English](CHANGELOG.md) | [Português (Brasil)](docs/pt-BR/README.md)
