# Engineering instructions — omegaalfa/utils

## Quality gates and completion

A change is ready only when all applicable gates pass:

- For release, PHPUnit and line coverage ≥95%; do not reach this by exclusions
  or tests without semantic value.
- Global MSI and Covered MSI ≥90%.
- PHPStan `level: max` with no diagnostics in `src/` and `tests/`.
- `composer validate --strict`, `composer audit`, `composer check-platform-reqs`,
  lint, and CS Fixer all exit successfully.
- CI matrix is green on PHP 8.4, 8.5, and 8.6.
- Triage Infection errors and timeouts individually. A mutation report with
  these diagnostics is not `READY` until there is a reproducible cause, an
  approved decision, and documented residual risk.
- Documentation, changelog, and roadmap describe contract changes.

During an audit phase, record the baseline before editing configuration. Do not
change production code before approval of the corresponding roadmap.

## Engineering discipline (Karpathy rules)

1. **Think before coding:** State assumptions, edge cases, and ambiguities before editing.
2. **Keep it simple:** Write the minimum clear code that solves the request; avoid speculative abstractions and overengineering.
3. **Make surgical changes:** Change only what was requested. Do not refactor or reformat unrelated sections.
4. **Prove it works:** Validate each change with the applicable tests, commands, or static analysis before finishing.
