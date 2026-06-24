# Contributing

Thanks for considering a contribution to __BUNDLE_TITLE__!

## Local setup

```bash
git clone git@github.com:__VENDOR_LOWER__/__NAME_KEBAB__-bundle.git
cd __NAME_KEBAB__-bundle
composer install
```

## Quality gates

Every pull request must keep the full quality suite green. Run it locally with
the provided `composer` scripts before pushing:

```bash
composer test       # PHPUnit (unit + functional), deprecations are errors
composer phpstan     # static analysis (level 8, container-aware)
composer cs          # coding standards (dry-run); use `composer cs-fix` to fix
```

- Every PHP file must start with `declare(strict_types=1);`.
- New behaviour needs tests; security-relevant behaviour needs a regression test.
- Public API additions must be documented in `docs/`.

## Backward-compatibility promise

This bundle follows [Semantic Versioning](https://semver.org/) and the
[Symfony backward-compatibility promise](https://symfony.com/doc/current/contributing/code/bc.html).

- Only symbols **not** marked `@internal` are part of the public API. Classes and
  interfaces marked `@api` are guaranteed to remain stable within a major version.
- `@internal` and `@experimental` symbols are excluded from the BC promise and may
  change at any time.
- Deprecations are introduced in a minor release using
  `trigger_deprecation()` / `setDeprecated()`, documented in `UPGRADE-*.md`, and
  removed only in the next major release.
- Breaking changes are batched into major releases with an upgrade guide.

## Commit messages & releases

Use clear, imperative commit messages. Releases and the changelog are produced
from merged pull requests; user-facing changes must update `CHANGELOG.md`.
