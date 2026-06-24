---
description: Audit a Symfony bundle against the 98-rule canonical rubric and report a MUST/SHOULD/MAY compliance score.
argument-hint: "[path-to-bundle]  (defaults to .)"
allowed-tools: Bash, Read, Edit, Grep, Glob
---

# Audit a Symfony bundle

Score the bundle against `${CLAUDE_PLUGIN_ROOT}/skills/symfony-bundle-rubric/rubric.json`.

Target: **${ARGUMENTS:-.}**

## Steps

1. Run the scorer:

   ```bash
   php "${CLAUDE_PLUGIN_ROOT}/scripts/audit.php" "${ARGUMENTS:-.}"
   ```

2. Read the output. The verdict is **state of the art** only when every MUST passes.
   For each failing rule, look it up in the rubric (`rubric.json` / `rubric.md`) to get the
   rule text, rationale, the exact `verification` command, and the reference bundles.

3. Distinguish two kinds of failures:
   - **Genuine gaps** in the bundle → propose a concrete fix grounded in the rule's evidence.
   - **Not-applicable SHOULD/MAY** (e.g. `twig-runtime-split` for a bundle that ships no Twig,
     `monorepo-replace-sync` for a single package) → say so explicitly; do not invent features.

4. Offer to apply the high-value fixes (MUST first, then SHOULD that genuinely apply). When the
   user agrees, edit the bundle and re-run the audit to confirm.

5. Summarise: the weighted score, MUST status, the top 3 improvements, and what is intentionally N/A.

Use `--json` for machine-readable output, `--only=MUST` to focus, and `--quiet` for the summary only.
Use the deep-dive skills (`bundle-dependency-injection`, `bundle-testing`, `bundle-ci-cd`,
`bundle-security`, `bundle-release`) when explaining or fixing a dimension.
