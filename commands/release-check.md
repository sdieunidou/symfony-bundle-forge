---
description: Pre-release quality gate — run the rubric MUST audit plus the real toolchain (composer validate, PHPStan, CS, PHPUnit) and block on any failure.
argument-hint: "[path-to-bundle]  (defaults to .)"
allowed-tools: Bash, Read, Edit, Grep, Glob
---

# Release gate

Run the full quality gate before tagging a release of **${ARGUMENTS:-.}**.

## Steps

1. **Rubric MUST gate** (must be 0 failures):

   ```bash
   php "${CLAUDE_PLUGIN_ROOT}/scripts/audit.php" "${ARGUMENTS:-.}" --only=MUST
   ```

2. **Real toolchain** (run from the bundle directory; install first if needed):

   ```bash
   cd "${ARGUMENTS:-.}"
   composer validate --strict
   composer install --no-interaction --no-progress
   composer phpstan
   composer cs
   composer test
   ```

3. **Release hygiene checklist** — verify and report:
   - `CHANGELOG.md` has an entry for the version being released (not just `Unreleased`).
   - `UPGRADE-*.md` documents any breaking change with before/after code.
   - `.gitattributes` export-ignores all dev artefacts (no `tests/`, `docs/`, CI config in the dist archive).
   - The git working tree is clean and the version/branch-alias is consistent.
   - No `@internal`/`@experimental` symbol leaked into the documented public API.

4. **Verdict**: PASS only if the MUST audit is green AND every tool above exits 0 AND the
   checklist holds. Otherwise list precisely what blocks the release and offer to fix it.

Never tag or push a release yourself unless the user explicitly asks.
