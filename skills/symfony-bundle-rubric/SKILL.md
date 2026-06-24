---
name: symfony-bundle-rubric
description: The canonical 98-rule rubric for building a state-of-the-art Symfony bundle (Symfony 6.4/7.4/8.x, PHP 8.2+), distilled from the 15 most-used community bundles. Use whenever creating, reviewing, auditing or releasing a Symfony bundle, deciding bundle architecture/DI/config/testing/CI/packaging/security/docs, or answering "is this bundle's <X> best practice?". Triggers — symfony bundle, AbstractBundle, bundle extension, compiler pass, bundle best practice, bundle audit, bundle scaffold, composer symfony-bundle, bundle CI matrix, bundle phpstan, bundle release.
---

# Canonical Symfony-bundle rubric

This skill is the single source of truth for what a state-of-the-art Symfony bundle looks like.
It was synthesised from a deep multi-expert analysis of the 15 most-used community bundles
(DoctrineBundle, api-platform/core, maker-bundle, EasyAdmin, Lexik JWT, scheb/2fa, Nelmio*, Knp*,
Vich, Liip, JMS, Stof) and hardened by an adversarial review against the corpus on disk.

## Files in this skill (read on demand — do not guess)

- **`rubric.json`** — the machine-readable rubric: 98 rules, each with `id`, `dimension`, `level`
  (MUST/SHOULD/MAY), `rule`, `rationale`, an exact shell `verification`, and `evidence_bundles`.
  Plus a `scaffold` (the file tree a compliant bundle must have) and `conflicts_resolved`.
  This is what `scripts/audit.php` runs.
- **`rubric.md`** — the same rules grouped by dimension, human-readable.
- **`SCAFFOLD.md`** — the exact file/dir tree of a compliant bundle, with MUST/SHOULD/MAY level and a content hint per file.
- **`CONFLICTS.md`** — the 14 design tensions the expert panel resolved with an explicit decision and rationale (e.g. PHP vs XML service config, AbstractBundle vs classic, PHPStan level, PHP/Symfony floor, monorepo vs single).

## How to use

- **Scaffolding / reviewing**: load `rubric.md` (overview) and `SCAFFOLD.md` (the tree). Apply MUST
  rules unconditionally; apply SHOULD unless genuinely not applicable; treat MAY as differentiators.
- **Auditing**: run `php scripts/audit.php <bundle>`; it executes every `verification`. For any failure,
  read that rule in `rubric.json` for the fix and the evidence.
- **Resolving a design choice**: check `CONFLICTS.md` first — the decision is already made and justified.

## The 15 dimensions

`architecture`, `dependency-injection`, `configuration`, `code-style`, `static-analysis`, `testing`,
`ci-cd`, `packaging-versioning`, `documentation`, `dx-recipes`, `deprecations`, `security`,
`internationalization`, `frontend-assets`, `modern-php`.

## Load-bearing decisions (the spine)

- **`AbstractBundle`** (Symfony 6.1+) with inline `configure()` / `loadExtension()` is the default;
  fall back to a classic `final` Bundle only for Security factories or fine-grained `PassConfig` ordering.
- **PHP service config** (`config/*.php`, ContainerConfigurator DSL) is mandatory; XML/YAML service files are forbidden.
- **Zero-config extension points** via `registerForAutoconfiguration()` / `registerAttributeForAutoconfiguration()` and `#[As*]` attributes; users never hand-write service tags.
- **Public API = interfaces** marked `@api`, concrete impls `final` + `@internal`, each public interface aliased for autowiring.
- **TreeBuilder** with `addDefaultsIfNotSet`, `->info()`, enum/validation, and a zero-config boot test.
- **PHPStan ≥ level 6 (8 target)**, container-aware (`phpstan-symfony`), no baseline, gated in CI.
- **PHPUnit 10.5/11/12 or phpunit-bridge**, deprecations are errors (`failOnDeprecation` / `SYMFONY_DEPRECATIONS_HELPER=max[self]=0`), Unit + Functional + DI-compile suites, a `MicroKernelTrait` test kernel.
- **CI matrix**: PHP 8.2–8.4 × Symfony 6.4/7.4/8.0 × lowest/highest, Flex pinning, `fail-fast:false`, separate required checks.
- **Packaging**: `type: symfony-bundle`, SPDX license, rich metadata, `.gitattributes export-ignore`, PSR-4 `src/`, branch-alias.
- **Composer constraints**: `php: ">=8.2"`, `symfony/*: "^6.4 || ^7.0 || ^8.0"`.

When in doubt, the rule's `verification` in `rubric.json` is authoritative.
