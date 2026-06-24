---
description: Scaffold a new state-of-the-art Symfony bundle (Symfony 6.4/7.4/8.x, PHP 8.2+) that passes the 98-rule rubric out of the box.
argument-hint: "<Vendor> <Name> [\"description\"]  e.g. Acme Greeting"
allowed-tools: Bash, Read, Edit, Write, Glob, Grep
---

# Forge a new Symfony bundle

You are scaffolding a brand-new Symfony bundle that must meet or beat the canonical
best-practices rubric in `${CLAUDE_PLUGIN_ROOT}/skills/symfony-bundle-rubric/rubric.json`.

User request: **$ARGUMENTS**

## Steps

1. **Resolve parameters.** From the request infer:
   - `--vendor` (PascalCase, e.g. `Acme`) and `--name` (PascalCase feature, e.g. `Greeting`).
   - `--description` (one sentence). If the user described a *feature/domain* (e.g. "a webhook dispatcher"), capture it — you will adapt the example feature to it in step 4.
   - `--author` / `--email` if known (otherwise leave the script defaults; offer to set them).
   - Target directory: default to `./<vendor>-<name>-bundle` in the current working directory unless the user gave a path.
   If vendor or name is missing, ask once, then proceed.

2. **Generate the scaffold** by running the generator (never hand-write the files — the
   generator emits a complete, rubric-compliant, already-tested bundle):

   ```bash
   php "${CLAUDE_PLUGIN_ROOT}/scripts/new-bundle.php" \
     --vendor=<Vendor> --name=<Name> \
     --description="<description>" \
     --author="<author>" --email="<email>" \
     --target=<target>
   ```

3. **Audit immediately** to confirm 57/57 MUST:

   ```bash
   php "${CLAUDE_PLUGIN_ROOT}/scripts/audit.php" <target>
   ```

4. **Adapt the example feature (if the user described their own domain).** The scaffold
   ships a working *greeting* example (a `GreeterInterface` extension point + `#[AsGreeter]`
   attribute + `GreetingManager` + compiler pass + console command + config + tests) that
   demonstrates every pattern. If the user wants a different feature, rename/replace the
   greeting domain with theirs, preserving the architecture:
   - keep the `AbstractBundle` + `configure()`/`loadExtension()` structure,
   - keep one public `*ManagerInterface` contract + one `*Interface` extension point + one `#[As*]` attribute,
   - keep the compiler-pass validation, the `:diagnose`-style command, the TreeBuilder, and the Unit/Functional/DI test split,
   - update `composer.json` keywords/description, `README.md`, `docs/`, `CHANGELOG.md` accordingly.
   Consult the skills `bundle-dependency-injection`, `bundle-testing` and `symfony-bundle-rubric` while doing so.
   If the user just wants the reference scaffold as-is, skip this step.

5. **Verify for real** (if `composer` and network are available):

   ```bash
   cd <target> && composer install --no-interaction \
     && composer test && composer phpstan && composer cs
   ```
   Fix anything that fails before reporting done. Re-run the audit after edits.

6. **Report**: the path, the audit score (MUST/SHOULD/MAY), and the next steps
   (init git, push, contribute a Flex recipe to `symfony/recipes-contrib`).

## Rules
- Do NOT lower the bundle's quality to make a step pass: fix the cause.
- Every generated PHP file must keep `declare(strict_types=1)` and the license header.
- Keep `final`, `@internal`, and `@api` markers intact when adapting.
