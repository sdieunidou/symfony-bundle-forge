---
name: scaffolding-a-bundle
description: How to generate and adapt a complete, rubric-compliant Symfony bundle from the bundled golden skeleton. Use when creating a new Symfony bundle, scaffolding bundle structure, wiring AbstractBundle + PHP service config + autoconfiguration + a TreeBuilder + tests + CI, or turning the greeting reference example into the user's own feature. Triggers — new symfony bundle, scaffold bundle, bundle skeleton, generate bundle, bundle boilerplate, AbstractBundle setup, bundle file structure.
---

# Scaffolding a Symfony bundle

The plugin ships a **golden skeleton** (`skeleton/`) — a real, working, 57/57-MUST bundle that
already passes PHPUnit, PHPStan (level 8), php-cs-fixer and `composer validate`. Generation is
deterministic; you do not reconstruct files by hand.

## Generate

```bash
php "${CLAUDE_PLUGIN_ROOT}/scripts/new-bundle.php" \
  --vendor=Acme --name=Greeting \
  --description="A pluggable greeting service for Symfony." \
  --author="Jane Doe" --email="jane@example.com" \
  --target=./acme-greeting-bundle
```

The generator copies `skeleton/`, substitutes tokens and renames tokenised paths. Tokens:
`__VENDOR__` (Acme), `__NAME__` (Greeting), `__NS__` (Acme\GreetingBundle), `__BUNDLE_CLASS__`
(AcmeGreetingBundle), `__ALIAS__` (acme_greeting), `__PACKAGE__` (acme/greeting-bundle),
`__CONFIG_CLASS__` (AcmeGreetingConfig), `__VENDOR_LOWER__`, `__NAME_KEBAB__`, `__AUTHOR_NAME__`,
`__AUTHOR_EMAIL__`, `__DESCRIPTION__`, `__YEAR__`, `__DATE__`.

Then **audit** (`scripts/audit.php <target>`) — expect "État de l'art — tous les MUST passent".

## What you get (the reference architecture)

- `src/<Vendor><Name>Bundle.php` — `final` `AbstractBundle` with `$extensionAlias`, `configure()`
  (TreeBuilder: defaults, `->info()`, enum, validation), `loadExtension()` (imports `config/services.php`,
  `registerAttributeForAutoconfiguration(AsGreeter)`, conditional console loading), and `build()` (adds the compiler pass).
- `src/Contracts/` — `GreeterInterface` (extension point, `@api`) + `GreetingManagerInterface` (public service, `@api`).
- `src/Attribute/AsGreeter.php` — `#[AsGreeter(style, priority)]` zero-config registration attribute.
- `src/Greeter/` — `GreetingManager` (consumes a priority-ordered `tagged_iterator`, optional logger via `nullOnInvalid`) + two built-in greeters.
- `src/DependencyInjection/Compiler/GreeterPass.php` — `final` `@internal` pass that fails the build with an actionable message on misconfiguration.
- `src/Command/GreetingDiagnoseCommand.php` — `#[AsCommand]` self-diagnostic.
- `src/Exception/` — `ExceptionInterface` (`@api`) + a helpful `UnknownStyleException`.
- `config/services.php` + `config/console.php` — PHP ContainerConfigurator DSL.
- `tests/` — `TestKernel` (MicroKernelTrait, isolated temp dirs, `getProjectDir()` redirected),
  `Unit/`, `Functional/` (`KernelTestCase`), `DependencyInjection/ContainerTest`, a test-only AllPublic pass.
- All the meta: `composer.json`, `phpunit.xml.dist` (phpunit-bridge, `max[self]=0`), `phpstan.dist.neon`
  (level 8, container-aware), `.php-cs-fixer.dist.php`, `.editorconfig`, `.gitattributes`, `.gitignore`,
  `infection.json5`, `.doctor-rst.yaml`, `.symfony.bundle.yaml`, `docs/*.rst`, `translations/`,
  `LICENSE`, `README.md`, `CHANGELOG.md`, `UPGRADE.md`, `CONTRIBUTING.md`, `SECURITY.md`,
  `.github/workflows/` (ci, static-analysis, coding-standards, docs, mutation) + `dependabot.yml` + `FUNDING.yml`.

## Adapt the example to a real domain

The *greeting* feature is a reference implementation of every pattern. To make it the user's
feature (e.g. a webhook dispatcher, a money formatter), rename the domain while preserving the
architecture: one public `*ManagerInterface`, one `*Interface` extension point, one `#[As*]`
attribute, the compiler-pass validation, the TreeBuilder, the command, and the test split. Update
`composer.json` keywords/description, `README.md`, `docs/`, `CHANGELOG.md`. Then re-run the audit
and the real toolchain (`composer test && composer phpstan && composer cs`).

## Gotchas baked into the skeleton (do not regress them)

- A bundle must NOT ship `symfony/flex` in `require-dev` (it applies app recipes that contaminate the
  package). CI pins Symfony versions with the Flex *tool* + `SYMFONY_REQUIRE`.
- The test kernel needs `symfony/runtime` so `FrameworkBundle::boot()` does not leave an error handler
  registered (PHPUnit would flag the test risky).
- Override the test kernel's `getProjectDir()` so `config/reference.php` is not dumped into the bundle.
- `loadExtension(array $config)` cannot add a value type (contravariance vs `AbstractBundle`); the one
  `missingType.iterableValue` is the sole, commented PHPStan ignore (no baseline).
- Use ONE autoconfiguration mechanism per tag (attribute OR interface) to avoid double-tagging.
