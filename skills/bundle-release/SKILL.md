---
name: bundle-release
description: Packaging, versioning, backward-compatibility and release practices for Symfony bundles — composer.json hygiene, .gitattributes export-ignore, SemVer & BC promise, @api/@internal, deprecation cycles (trigger_deprecation / setDeprecated), CHANGELOG/UPGRADE, branch-alias, Flex recipe, release automation. Use when preparing a release, writing composer.json, deprecating an API, or documenting an upgrade. Triggers — bundle release, composer.json bundle, gitattributes export-ignore, semver bundle, deprecate symfony, trigger_deprecation, UPGRADE.md, branch-alias, flex recipe.
---

# Bundle packaging, versioning & release

Authoritative rules: `symfony-bundle-rubric` skill, dimensions `packaging-versioning`, `deprecations`,
`documentation`, `dx-recipes`.

## composer.json hygiene (MUST)
- `type: "symfony-bundle"`, SPDX `license`, rich `description`/`homepage`/`authors`/`keywords` (≥3).
- `require`: `"php": ">=8.2"`, `symfony/*: "^6.4 || ^7.0 || ^8.0"` (multi-major OR range, never a single major), plus `symfony/deprecation-contracts` (or `doctrine/deprecations` for Doctrine bundles).
- `autoload` PSR-4 → `src/` only; `autoload-dev` → `tests/`; never map the repo root or `""`.
- `config.sort-packages: true`; explicit `config.allow-plugins`; leave `minimum-stability` unset (or pair `dev` with `prefer-stable: true`).
- `scripts` (`test`, `phpstan`, `cs`, `cs-fix`) + `scripts-descriptions`; `extra.branch-alias`; `conflict`/`suggest` where real.
- Do NOT ship `symfony/flex` in `require-dev` (recipe contamination) or commit `composer.lock`.

## .gitattributes (MUST)
`export-ignore` every dev artefact (`/tests`, `/docs`, `/.github`, `phpunit.xml.dist`, `phpstan*.neon*`,
`.php-cs-fixer*`, `.editorconfig`, dotfiles, `infection.json5`) so prefer-dist archives stay lean.

## Backward compatibility
- Public API = symbols not `@internal`; mark the supported surface `@api`. Write the BC/SemVer policy in `CONTRIBUTING.md`.
- Deprecate through a cycle: `trigger_deprecation('vendor/pkg', 'X.Y', '...')` and TreeBuilder
  `->setDeprecated()` / service `->deprecate()`. Never `@trigger_error(E_USER_DEPRECATED)` or docblock-only `@deprecated`. Remove only in the next major.
- Maintain `CHANGELOG.md` (Keep a Changelog) and `UPGRADE-x.y.md` with before/after code for every break.

## DX & release
- Contribute a **Flex recipe** (`manifest.json` to `symfony/recipes-contrib`) so `composer require` auto-registers and drops sensible defaults.
- Ship Maker commands / `#[AsCommand]` onboarding (key/asset generation, config check) when users must write boilerplate.
- Automate releases (release-please / milestone- or tag-triggered workflow). Run `${CLAUDE_PLUGIN_ROOT}/scripts/audit.php --only=MUST` plus `composer validate/phpstan/cs/test` as the gate before tagging.
