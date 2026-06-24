---
name: bundle-ci-cd
description: CI/CD and automation for Symfony bundles — GitHub Actions test matrix (PHP × Symfony LTS/stable × lowest/highest), Flex version pinning, separate required status checks, static-analysis & coding-standards gates, coverage upload, Dependabot, SHA-pinned actions, release automation. Use when writing or fixing a bundle's .github/workflows, CI matrix, or release pipeline. Triggers — bundle CI, github actions symfony, SYMFONY_REQUIRE, prefer-lowest, dependabot, composer validate CI, lint:container, release automation.
---

# Bundle CI/CD

Authoritative rules: `symfony-bundle-rubric` skill, dimension `ci-cd`. The skeleton ships five
separate workflows so each is an independently-requireable status check.

## The test matrix (`ci.yml`)
- `php: [8.2, 8.3, 8.4]` × `symfony: [6.4.*, 7.4.*, 8.0.*]` × highest, plus a `--prefer-lowest` row.
- **Exclude impossible cells**: Symfony 8.0 requires PHP 8.4, so exclude `(8.2|8.3, 8.0.*)`.
- `strategy.fail-fast: false`; pin Symfony per cell with the Flex tool + `SYMFONY_REQUIRE` env (never by editing composer.json).
- Steps: `composer validate --strict`, install (e.g. `ramsey/composer-install`), `lint:container` against the test kernel, `composer test`.
- A nightly `continue-on-error` job on dev/next Symfony (`minimum-stability: dev`) with fail-on-deprecation.

```yaml
strategy:
  fail-fast: false
  matrix:
    php: ['8.2','8.3','8.4']
    symfony: ['6.4.*','7.4.*','8.0.*']
    exclude: [{php: '8.2', symfony: '8.0.*'}, {php: '8.3', symfony: '8.0.*'}]
    include: [{php: '8.2', symfony: '6.4.*', deps: 'lowest'}]
env: { SYMFONY_REQUIRE: '${{ matrix.symfony }}' }
```

## Separate gates (each on `pull_request`, with `concurrency: cancel-in-progress`)
`static-analysis.yml` (PHPStan `--error-format=github`), `coding-standards.yml` (php-cs-fixer dry-run
+ `composer-normalize --dry-run` + `composer audit`), `docs.yml` (DOCtor-RST), `mutation.yml`
(Infection with `--min-msi`). Coverage uploaded (pcov → Codecov) from `ci.yml`.

## Hardening
- `permissions: contents: read` at workflow level; elevate only release jobs.
- **Pin third-party actions to a full version tag or SHA** (`actions/checkout@v4.2.2`, not `@v4`); let Dependabot bump them.
- `.github/dependabot.yml` for BOTH `composer` and `github-actions`, grouped.
- Make each gate a **required** status check on the protected branch — a check that exists but isn't required is decoration.

## Releases
Automate with release-please / a milestone- or tag-triggered workflow that creates the tag, GitHub
release and changelog. For a monorepo, automate the gitsplit/subtree publish.

## Do not
- Put `symfony/flex` in the package's `require-dev` (it applies app recipes into the package). Use the Flex *tool* in CI instead.
