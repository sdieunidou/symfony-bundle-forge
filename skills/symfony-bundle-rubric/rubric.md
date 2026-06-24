# Canonical rubric — state-of-the-art Symfony bundle

> 98 rules across 15 dimensions. Target: Symfony ^6.4 || ^7.4 || ^8.0, PHP 8.2+.

## ARCHITECTURE

- **[MUST]** `final-bundle-class` — Seal the bundle class against extension using EITHER the `final` keyword OR a `/** @final */` docblock (the latter only if a transitional BC concern forbids the keyword), and keep it free of business logic. build()/loadExtension() may only register compiler passes (with explicit PassConfig type/priority when ordering matters) and security factories.
  - verify: `grep -Eq 'final class .*Bundle|/\*\* @final \*/' src/*Bundle.php && [ -z "$(grep -nhE 'new [A-Z][A-Za-z]*\(\)|->get\(' src/*Bundle.php | grep -vE 'Pass\(\)|Factory\(\)|Configurator\(\)')" ]`
- **[MUST]** `src-flat-layout` — Place all PHP under src/ and keep config/, templates/, translations/, public/ at the repository root. If you retain the classic Bundle base class, override getPath() to return dirname(__DIR__) so root-level resources are discovered (AbstractBundle resolves this automatically).
  - verify: `test -d src && { grep -qE 'extends AbstractBundle' src/*Bundle.php || grep -qE 'return .*dirname\(__DIR__\)' src/*Bundle.php; }`
- **[MUST]** `concern-segmented-namespaces` — Partition src/ into single-responsibility sub-namespaces by concern (Command/, DependencyInjection/, DependencyInjection/Compiler/, EventListener/, Twig/, Contracts/ or interfaces at root, etc.). One class per file, one compiler pass per file under DependencyInjection/Compiler/.
  - verify: `test -d src/DependencyInjection && { test -d src/DependencyInjection/Compiler || grep -qE 'extends AbstractBundle' src/*Bundle.php; }`
- **[MUST]** `internal-final-infra` — Mark every DI/infrastructure class (Extension, Configuration, every compiler pass, data collectors, factories, internal helpers, adapters) both final and /** @internal */. These classes form zero public API surface.
  - verify: `! find src -path '*DependencyInjection*' -name '*.php' -exec grep -L '@internal' {} \; | grep -q .`
- **[MUST]** `public-api-via-interfaces-and-api-annotation` — Express every user-facing extension point as an interface, keep concrete implementations final/@internal, and provide a service alias on each public interface so consumers autowire against a stable contract. POSITIVELY mark every intentionally-extendable class/method with /** @api */ (not merely @internal on everything else), so the supported surface is explicit, not inferred.
  - verify: `find src -name '*Interface.php' | grep -q . && grep -rnqE '[-]>alias\(.*Interface::class' config/ && grep -rqE '@api' src/`
- **[SHOULD]** `abstractbundle-default` — Extend Symfony\Component\HttpKernel\Bundle\AbstractBundle (Symfony 6.1+) and implement configure(DefinitionConfigurator) / loadExtension(array,ContainerConfigurator,ContainerBuilder) inline, collapsing the classic Bundle + Extension + Configuration triad into one class. Fall back to a classic Bundle ONLY to register security authenticator/user-provider/firewall-listener factories or when fine-grained PassConfig ordering is required — and document that reason in a class comment.
  - verify: `grep -rqE 'extends AbstractBundle' src/*Bundle.php || { grep -rqE 'class .*Bundle extends Bundle' src/*Bundle.php && grep -rnqE 'addAuthenticatorFactory|PassConfig::' src/*Bundle.php; }`
- **[SHOULD]** `bc-policy-document` — Ship a written backward-compatibility / SemVer policy (a BC-policy section in CONTRIBUTING.md or a dedicated doc) stating what is covered by the @api surface, how deprecations are phased, and what @internal/@experimental excludes from the promise.
  - verify: `grep -rqiE 'backward.?compat|bc.?promise|semver|@api|@experimental' CONTRIBUTING.md docs/ 2>/dev/null`
- **[SHOULD]** `shutdown-resource-cleanup` — If the bundle holds external resources (DB connections, file handles, network/HTTP clients), implement the bundle shutdown() (and/or a ResetInterface reset) lifecycle to release them, so resources do not leak in test and long-running (RoadRunner/Swoole/FrankenPHP) environments.
  - verify: `! grep -rqlE 'new (Connection|Client|Filesystem)|fopen\(' src/ || grep -nqE 'function shutdown|function reset' src/*Bundle.php src/`
- **[SHOULD]** `twig-runtime-split` — If the bundle ships Twig integration, split it into a thin AbstractExtension (declares functions/filters, tagged twig.extension) plus a separate RuntimeExtensionInterface implementation (holds heavy dependencies, tagged twig.runtime) so the runtime is lazy-loaded. Lint shipped Twig templates with twig-cs-fixer in CI.
  - verify: `! ls templates/*.twig src/Resources/views/*.twig 2>/dev/null | head -1 || (grep -rlqE 'RuntimeExtensionInterface' src/Twig 2>/dev/null && ls .twig-cs-fixer*.php 2>/dev/null)`

## CI CD

- **[MUST]** `ci-matrix-php-symfony-lowest` — Run a GitHub Actions test matrix crossing every supported PHP (8.2-8.4, add 8.5 as it stabilizes) x Symfony 6.4 LTS AND 7.x (AND 8.x once released), including at least one --prefer-lowest row (lowest PHP + lowest Symfony) plus the default highest rows. Set strategy.fail-fast:false and pin Symfony per cell with symfony/flex + SYMFONY_REQUIRE (not by editing composer.json).
  - verify: `grep -rqE 'fail-fast:\s*false' .github/workflows/ && grep -rqE 'prefer-lowest|lowest' .github/workflows/ && grep -rqE 'SYMFONY_REQUIRE|symfony/flex' .github/workflows/ && grep -rqE '6\.4|7\.[0-9]|8\.0' .github/workflows/`
- **[MUST]** `composer-validate-and-container-lint` — Run `composer validate --strict` on every push/PR, and `bin/console lint:container` against the test kernel as a step before the test suite to catch service-wiring errors static analysis cannot.
  - verify: `grep -rqE 'composer validate' .github/workflows/ && grep -rqE 'lint:container' .github/workflows/`
- **[MUST]** `separate-required-status-checks` — Split CI into separately-named jobs/workflows per concern (tests, static-analysis, coding-standards, composer-validate, docs), trigger every one on pull_request, and enforce them as required status checks on the protected default/maintenance branch. Declare workflow-level concurrency with cancel-in-progress:true and minimal permissions (default contents:read), elevating only release jobs.
  - verify: `grep -rqE 'pull_request' .github/workflows/ && test $(ls .github/workflows/ | wc -l) -ge 3 && grep -rqE 'concurrency:|cancel-in-progress' .github/workflows/`
- **[MUST]** `dependabot-both-ecosystems` — Commit .github/dependabot.yml (or renovate.json) configured for BOTH the github-actions and composer ecosystems with grouped updates, so action pins stay current and dependency CVEs generate PRs automatically.
  - verify: `test -f .github/dependabot.yml && test $(grep -cE 'package-ecosystem:\s*"?(composer|github-actions)' .github/dependabot.yml) -ge 2`
- **[SHOULD]** `cross-platform-ci` — For bundles that generate files or manipulate filesystem paths (any Maker/generator bundle, which this rubric recommends shipping), add a Windows (and optionally macOS) CI leg for at least the LTS Symfony version to catch CRLF and path-separator bugs invisible on Linux-only CI.
  - verify: `! grep -rqlE 'AbstractMaker|skeleton|file_put_contents|Filesystem' src/ || grep -rqE 'windows-latest|macos-latest' .github/workflows/`
- **[SHOULD]** `dev-stability-and-optional-dep-jobs` — Add a non-blocking job (continue-on-error / allow_failure) testing the next/dev Symfony (minimum-stability:dev) with --fail-on-deprecation, ideally on a nightly schedule cron. Add jobs (or PHPUnit groups) that run with each optional dependency absent and present to prove the conditional-loading/nullOnInvalid wiring degrades gracefully.
  - verify: `grep -rqE 'schedule:|cron:|minimum-stability.*dev|continue-on-error|allow_failure|fail-on-deprecation' .github/workflows/`
- **[SHOULD]** `pin-actions-to-sha-or-version` — Pin every third-party GitHub Action and reusable workflow to a specific version tag or commit SHA (not a floating major like @v4 or @main), so the CI supply chain is deterministic; let dependabot bump the pins.
  - verify: `! grep -rhE 'uses:\s+[^.][^@]+@(main|master|v?[0-9]+)\s*$' .github/workflows/ 2>/dev/null | grep -vqE '@(v?[0-9]+\.[0-9]+\.[0-9]+|[0-9a-f]{40})'`
- **[SHOULD]** `release-automation` — Automate releases rather than tagging by hand: release-please (conventional commits) or a milestone-/tag-triggered workflow that creates the tag, GitHub release and changelog. For a monorepo, automate the gitsplit/subtree publish on release.
  - verify: `grep -rqE 'release-please|milestone|gitsplit|splitsh|action-gh-release' .github/workflows/`
- **[SHOULD]** `monorepo-replace-sync` — ONLY for a monorepo split into sub-packages: the root composer.json MUST declare replace for every sub-package, and a CI test (a ComposerJsonTest, or api-platform's pmu check-dependencies) MUST assert replace coverage and inter-package version constraints stay in sync, preventing accidental coupling between components.
  - verify: `! ls src/*/composer.json 2>/dev/null | head -1 || (jq -e '.replace!=null' composer.json && grep -rlqE 'ComposerJson|check-dependencies|pmu' tests/ .github/)`

## CODE STYLE

- **[MUST]** `strict-types-everywhere` — Begin every PHP file in src/, tests/ and config/ with declare(strict_types=1);, enforced by the formatter (php-cs-fixer declare_strict_types => true / ECS DeclareStrictTypesFixer) gated in CI. Do NOT copy the Symfony-core convention of omitting it — that convention is for the framework monorepo, not a standalone bundle.
  - verify: `test -z "$(grep -rL 'declare(strict_types=1)' src/ tests/ config/ --include='*.php' 2>/dev/null)"`
- **[MUST]** `code-style-tool-and-ci-gate` — Ship a committed code-style config (php-cs-fixer .php-cs-fixer.dist.php with @Symfony + @Symfony:risky + @PHP82Migration + declare_strict_types + ordered_imports + global_namespace_import + native_function_invocation + header_comment; OR the Doctrine Coding Standard via PHPCS; OR ECS) covering src/, config/ and tests/, and run it as a BLOCKING CI job in check/dry-run mode.
  - verify: `ls .php-cs-fixer.dist.php .php-cs-fixer.php ecs.php phpcs.xml.dist 2>/dev/null | head -1 && grep -rqE 'php-cs-fixer (check|fix)|cs-fixer.*--dry-run|cs-fixer.*--diff|bin/ecs|phpcs' .github/workflows/`
- **[MUST]** `editorconfig-all-filetypes` — Commit a root .editorconfig with root=true covering [*], [*.php], [*.{yaml,yml}], [*.xml], [*.{json,md}], [*.neon] and [*.rst] — at minimum charset=utf-8, end_of_line=lf, insert_final_newline=true, trim_trailing_whitespace, and per-type indent (4 spaces PHP). Export-ignore it.
  - verify: `test -f .editorconfig && grep -q 'root = true' .editorconfig && grep -qE '\[\*\.php\]' .editorconfig && grep -q 'insert_final_newline' .editorconfig`
- **[SHOULD]** `license-header-enforced` — Enforce a uniform license/copyright file header on every source file via the formatter (php-cs-fixer header_comment or a PHPCS header sniff), excluding code-generation skeleton templates (e.g. *.tpl.php).
  - verify: `grep -rqE "header_comment|'header'\s*=>" .php-cs-fixer.dist.php .php-cs-fixer.php 2>/dev/null`
- **[SHOULD]** `ordered-imports-global-namespace` — Enforce ordered imports plus explicit use function / use const for global-namespace symbols (php-cs-fixer ordered_imports + global_namespace_import + native_function_invocation, or the Doctrine/Slevomat equivalents).
  - verify: `grep -rqE 'ordered_imports|global_namespace_import|native_function_invocation|ReferenceUsedNamesOnly' .php-cs-fixer.dist.php .php-cs-fixer.php ecs.php phpcs.xml.dist 2>/dev/null`

## CONFIGURATION

- **[MUST]** `treebuilder-zero-config-defaults` — If you ship a TreeBuilder, every array node uses addDefaultsIfNotSet() and every leaf has an explicit default (defaultValue/defaultTrue/defaultFalse/defaultNull), so an empty/absent config block yields a fully working bundle. Verify in a test that the test kernel boots with NO bundle config. Use beforeNormalization() to expand a one-liner shorthand into a full default setup.
  - verify: `grep -rqE 'addDefaultsIfNotSet|defaultValue|defaultTrue|defaultFalse|defaultNull' src/ && grep -riqE 'without.*config|zero.?config|bootsWithout|processConfiguration|defaultConfig|emptyConfig|NoConfig' tests/`
- **[MUST]** `config-info-on-nodes` — Attach ->info('...') (and ->example(...) where useful) to every non-trivial config node so config:dump-reference and the generated docs reference stay in sync with code automatically.
  - verify: `grep -rqE '[-]>info\(' src/`
- **[MUST]** `config-validation-enums` — Validate config at compile time: enumNode (or ->values(), backed-enum cases) for constrained choices; min()/cannotBeEmpty()/requiresAtLeastOneElement() for constraints; canBeEnabled()/canBeDisabled() for optional features; validate()->ifTrue()->thenInvalid() for cross-field and security-widening rules — all with human-readable messages naming the node path.
  - verify: `! test -f src/DependencyInjection/Configuration.php || grep -qE 'enumNode|->values\(|thenInvalid|cannotBeEmpty|canBeEnabled|canBeDisabled|->min\(' src/DependencyInjection/Configuration.php`
- **[MUST]** `config-deprecation-cycle` — Deprecate config nodes through a release cycle with TreeBuilder ->setDeprecated('vendor/package','X.Y','message') before removing them in a major; never silently remove or rename config keys between minors.
  - verify: `! test -f src/DependencyInjection/Configuration.php || true`
- **[SHOULD]** `config-shorthand-normalization` — Use beforeNormalization() to accept ergonomic shorthand (bare string promoted to {service:...}/{id:...}, scalar '*' coerced to array, flat keys promoted into named-instances arrays) and fixXmlConfig() for nodes needing singular XML element names.
  - verify: `! test -f src/DependencyInjection/Configuration.php || grep -qE 'beforeNormalization|fixXmlConfig|ifString' src/DependencyInjection/Configuration.php`
- **[MAY]** `immutable-fluent-config-alternative` — For per-resource (not global) configuration, a fluent immutable PHP DSL (final classes with private constructor + static new() factory + chaining, backed by final readonly DTO carriers) consumed in user controllers is a legitimate refactoring-safe alternative to a TreeBuilder. When chosen, the TreeBuilder defaults/info/validation rules do not apply; ship copy-pasteable docblock examples instead.
  - verify: `grep -rqlE 'final readonly class' src/ 2>/dev/null || test -f src/DependencyInjection/Configuration.php`
- **[MAY]** `xsd-no-drift` — PHP service config is mandatory, so XML SERVICE files are forbidden. If you additionally accept user-facing XML SEMANTIC config, ship an XSD, wire getXsdValidationBasePath()/getNamespace(), and add a test asserting the schema matches the current TreeBuilder nodes — a stale XSD is worse than none.
  - verify: `! ls config/schema/*.xsd src/Resources/config/schema/*.xsd 2>/dev/null | head -1 || grep -rqE 'getXsdValidationBasePath|getNamespace' src/`

## DEPENDENCY INJECTION

- **[MUST]** `php-dsl-service-definitions` — Define ALL services in PHP using the ContainerConfigurator DSL (config/*.php returning a static closure), never XML or YAML. Split service files per feature area and load them conditionally. Set ->defaults()->private(); use ->public() only on console commands and the rare fetch-by-id service.
  - verify: `ls config/*.php >/dev/null 2>&1 && ! ls config/services.{xml,yaml,yml} src/Resources/config/services.{xml,yaml,yml} >/dev/null 2>&1`
- **[MUST]** `interface-aliases-autowiring` — For every public service, register an interface (or concrete class) alias so consumers autowire by type. For multi-instance bundles (multiple connections/managers/mappers), add named autowiring via registerAliasForArgument($id, Type::class, '%s.suffix').
  - verify: `grep -rnqE '[-]>alias\(' config/`
- **[MUST]** `register-for-autoconfiguration` — Call registerForAutoconfiguration(TheInterface::class)->addTag(...) for every user-implementable extension-point interface, and registerAttributeForAutoconfiguration(TheAttribute::class, ...) for every bundle-specific PHP 8 attribute. Users must never write service YAML/tags to register implementations.
  - verify: `grep -rnqE 'registerForAutoconfiguration|registerAttributeForAutoconfiguration' src/`
- **[MUST]** `optional-deps-null-on-invalid` — Inject optional framework services (translator, logger, security.*, request_stack, doctrine, mailer, clock) with ->nullOnInvalid()/->ignoreOnInvalid() and nullable typed arguments, so the container compiles without those packages installed.
  - verify: `grep -rnqE 'nullOnInvalid|ignoreOnInvalid' config/`
- **[MUST]** `conditional-feature-loading` — Load optional integration service files and config sub-trees only when the relevant package/class is present (class_exists/interface_exists or Composer\InstalledVersions::isInstalled) or the feature is enabled in config.
  - verify: `grep -rnqE 'class_exists|interface_exists|InstalledVersions::isInstalled' src/`
- **[MUST]** `tagged-iterator-locator-extension-points` — Collect extension-point services via priority-aware TaggedIteratorArgument (ordered iteration) or ServiceLocatorArgument/tagged_locator (keyed lookup by alias), never a hard-coded service list. Use ServiceClosureArgument for callbacks handed to non-Symfony libraries.
  - verify: `grep -rnqE 'TaggedIteratorArgument|ServiceLocatorArgument|tagged_iterator|tagged_locator|ServiceClosureArgument' src/ config/`
- **[MUST]** `focused-final-compiler-passes` — Implement compiler passes as small single-responsibility final @internal classes, each guarding with hasDefinition()/has() before acting, registered with explicit PassConfig type and integer priority when ordering matters. Use abstract_arg('description') for arguments a pass must fill, so missing wiring is a compile error.
  - verify: `for f in src/DependencyInjection/Compiler/*.php; do test -e "$f" && grep -q 'final class' "$f" && grep -qE 'hasDefinition|has\(' "$f"; done`
- **[MUST]** `security-factory-via-build` — For bundles extending Symfony Security, register AuthenticatorFactoryInterface / UserProviderFactoryInterface / FirewallListenerFactoryInterface in Bundle::build() via $security->addAuthenticatorFactory(...), and validate factory config (e.g. configured class implements the required interface) with thenInvalid()/InvalidConfigurationException. (Applies only to security-integration bundles.)
  - verify: `! ls src/Security 2>/dev/null || grep -rnqE 'addAuthenticatorFactory|AuthenticatorFactoryInterface' src/`
- **[SHOULD]** `env-var-friendly-config` — Make scalar config nodes env-var friendly for 12-factor deployments: avoid validate() chains that break on unresolved %env()% placeholders; resolve boolean feature flags via resolveEnvPlaceholders() when used as switches; and use env() processors (env(default::string:...), env(bool:...)) for paths, binaries and toggles.
  - verify: `! grep -rqE 'feature.*flag|->validate\(\)' src/DependencyInjection/ || grep -rnqE 'resolveEnvPlaceholders|env\(' src/ config/`
- **[SHOULD]** `prepend-extension-zero-config` — Implement PrependExtensionInterface (or AbstractBundle::prependExtension) to auto-configure other bundles' config the integration needs (Twig paths/form themes, property_info, framework serializer, optional bundle enablement) rather than forcing users to edit config.
  - verify: `grep -rnqE 'PrependExtensionInterface|function prepend|function prependExtension' src/`
- **[SHOULD]** `decoration-not-class-params` — Extend or wrap existing services with ->decorate('id', null, priority) (debug/traceable wrappers, integration adapters), never legacy <service>.class container parameters.
  - verify: `! grep -rnqE "\.class'\s*,|'.*\.class'\s*=>" config/*.php 2>/dev/null`
- **[SHOULD]** `child-definition-prototype` — For families of near-identical services (per-connection, per-firewall, per-name resolver/loader/listener), define an abstract ->abstract() parent and derive instances via new ChildDefinition('parent.id') instead of copy-pasting definitions.
  - verify: `! grep -rqE '[-]>abstract\(\)' config/ src/ || grep -rqE 'ChildDefinition|[-]>abstract\(\)' config/ src/`
- **[SHOULD]** `lazy-and-kernel-reset` — Mark heavy/rarely-instantiated services ->lazy(), and tag every request-scoped stateful service kernel.reset (implementing ResetInterface) so the bundle is safe under long-running runtimes (RoadRunner, Swoole, FrankenPHP).
  - verify: `grep -rnqE '[-]>lazy\(\)|kernel.reset' config/`

## DEPRECATIONS

- **[MUST]** `runtime-deprecation-machine-readable` — Emit every runtime deprecation through a machine-readable mechanism: trigger_deprecation() from symfony/deprecation-contracts (require it for non-Doctrine bundles) OR Doctrine\Deprecations\Deprecation::trigger() from doctrine/deprecations (for Doctrine-ecosystem bundles), with ->deprecate() on deprecated service definitions and ->setDeprecated() on config nodes. Never use @trigger_error(E_USER_DEPRECATED) or a docblock-only @deprecated. On PHP 8.4+-only code the native #[\Deprecated] attribute is also acceptable for methods/classes.
  - verify: `(grep -qE 'symfony/deprecation-contracts|doctrine/deprecations' composer.json) && ! grep -rqE 'trigger_error\([^)]*E_USER_DEPRECATED' src/ && (! grep -rqE '@deprecated' src/ || grep -rqE 'trigger_deprecation\(|Deprecation::trigger' src/)`

## DOCUMENTATION

- **[MUST]** `docs-dir-topic-pages` — Ship a docs/ directory with an index page plus a dedicated topic page for every major integration/extension point (configuration reference, events, custom providers/renderers, commands, testing). Keep the README thin: badges, one-paragraph description, a Symfony/PHP compatibility table, a minimal quick-start (install + 3-5 steps to first value), and a link to the full docs — do not duplicate the full config reference in the README. Register docs via .symfony.bundle.yaml (doc_dir + maintained_branches) for symfony.com hosting.
  - verify: `test $(ls docs/ 2>/dev/null | grep -cE '\.(rst|md)$') -ge 2 && test -f .symfony.bundle.yaml && test $(wc -l < README.md) -lt 250`
- **[MUST]** `full-config-reference-and-doc-ci` — Provide a complete configuration reference page listing every config key with its default (mirroring the TreeBuilder, ideally generated from ->info() docstrings, with YAML/XML/PHP side-by-side blocks), and gate documentation in CI with a dedicated linter job (DOCtor-RST for RST, markdownlint for Markdown). Mark features introduced after first stable with .. versionadded:: directives.
  - verify: `grep -rqE 'configuration-block|Configuration Reference|config:dump-reference' docs/ && (ls .doctor-rst.yaml .markdownlint* 2>/dev/null | head -1) && grep -rqE 'doctor-rst|markdownlint' .github/workflows/`
- **[MUST]** `helpful-exceptions` — Throw actionable exceptions that name the config key, service id or attribute the user must fix, list valid alternatives when a value is unknown, and fail fast at container compile time for invalid wiring. Separate public (user-safe) and debug messages for runtime exceptions, and convert bad-input exceptions into safe HTTP responses (404/clean CLI error) so stack traces never leak.
  - verify: `grep -rnE 'throw new .*Exception\(' src/ | grep -iqE 'did you|available|valid|forgot|install|configure|expected'`
- **[MUST]** `changelog-and-upgrade` — Maintain a CHANGELOG.md (Keep a Changelog / Symfony conventions) and an UPGRADE-x.y.md (or UPGRADE.md) with before/after code for every breaking change. Do not rely solely on GitHub Releases/milestones — offline auditability and automated upgrade tooling depend on these files.
  - verify: `test -f CHANGELOG.md && ls UPGRADE*.md >/dev/null 2>&1`

## DX RECIPES

- **[SHOULD]** `flex-recipe` — Contribute a Symfony Flex recipe (manifest.json to symfony/recipes-contrib) so `composer require` auto-registers the bundle and drops a sensible default config file, and document the Flex install path noting which steps are automatic.
  - verify: `test -f recipe/manifest.json || grep -rqiE 'flex|recipes-contrib' README.md docs/ 2>/dev/null`
- **[SHOULD]** `maker-and-onboarding-commands` — If the bundle requires users to write boilerplate classes (controllers, providers, processors, filters, migrations), ship MakerBundle commands with skeleton templates that scaffold them and validate the make flow end-to-end in CI. Provide self-diagnostic/onboarding console commands (config check, key/asset generation) declared with #[AsCommand], loading long --help text from dedicated help files rather than inlining giant strings.
  - verify: `grep -rlqE 'extends AbstractMaker' src/ 2>/dev/null || grep -rqE '#\[AsCommand' src/Command/ 2>/dev/null || echo 'N/A for bundles with no user boilerplate'`

## FRONTEND ASSETS

- **[SHOULD]** `assetmapper-frontend-distribution` — If the bundle ships frontend assets (JS/CSS/Stimulus controllers), distribute them the modern Symfony way: place them under assets/ + public/ and integrate with AssetMapper (declare an importmap entry / a Stimulus controllers.json via symfony/stimulus-bundle) rather than requiring Webpack Encore, expose Twig/TwigComponent helpers for rendering, and version assets so cache-busting works. Document the AssetMapper and the legacy-Encore install paths.
  - verify: `! ls assets/ public/ src/Resources/public/ 2>/dev/null | head -1 || grep -rqE 'asset-mapper|stimulus-bundle|importmap|ux-' composer.json`

## INTERNATIONALIZATION

- **[SHOULD]** `translations-catalog-structure` — For any bundle emitting user-facing strings (labels, flash/error messages, validation messages), ship translation catalogs under a root translations/ directory named <Domain>.<locale>.<format> with a dedicated translation domain (not 'messages'), provide at least an English source catalog, prefer XLIFF 2.0 or PHP-array format, and use ICU MessageFormat for pluralization/interpolation. Inject the translator with ->nullOnInvalid() so the bundle still works without symfony/translation.
  - verify: `! grep -rqlE 'addFlash|trans\(|->info\(|ConstraintViolation' src/ || (test -d translations && ls translations/ | grep -qE '\.(xliff|xlf|php|yaml)$')`

## MODERN PHP

- **[SHOULD]** `backed-enums-for-options` — Model fixed sets of option values as PHP 8.1 backed enums, not final classes with public string constants. Use readonly classes/properties for value objects, DTOs and option carriers; use constructor property promotion and named arguments in attributes; prefer first-class callable syntax over string callables.
  - verify: `! grep -rqlE 'const [A-Z_]+ =' src/Config src/Enum 2>/dev/null || grep -rqlE '^enum |: int|: string' src/ 2>/dev/null`

## PACKAGING VERSIONING

- **[MUST]** `php-floor-8.2` — Require "php": ">=8.2" in composer.json require (never omit the PHP constraint). Run CI on PHP 8.2, 8.3, 8.4 and add 8.5 as it stabilizes. Do not raise the floor above 8.2 without a concrete language-feature justification documented in CONTRIBUTING.md.
  - verify: `jq -e '.require.php != null and (.require.php | test("8\\.2"))' composer.json`
- **[MUST]** `symfony-multi-major-range` — Express every symfony/* constraint as a multi-major OR range covering the LTS plus the next two majors: "^6.4 || ^7.0 || ^8.0". Never pin a single Symfony major.
  - verify: `jq -e '[.require | to_entries[] | select(.key|startswith("symfony/")) | .value | test("\\|\\|")] | any' composer.json`
- **[MUST]** `composer-type-symfony-bundle` — Set "type": "symfony-bundle" so Flex and Packagist classify and auto-register the package.
  - verify: `jq -e '.type == "symfony-bundle"' composer.json`
- **[MUST]** `composer-license-spdx` — Declare a valid SPDX license identifier (e.g. "license": "MIT") in composer.json and ship a matching LICENSE file at the repo root.
  - verify: `jq -e '.license != null and (.license|type=="string")' composer.json && ls LICENSE* >/dev/null 2>&1`
- **[MUST]** `composer-metadata-rich` — Populate description, homepage, authors (name + email or GitHub URL), and a keywords array of >=3 meaningful terms for Packagist discoverability.
  - verify: `jq -e '(.authors|length>0) and (.keywords|length>=3) and .description!=null' composer.json`
- **[MUST]** `config-sort-packages` — Set config.sort-packages: true so require/require-dev stay alphabetically ordered with clean diffs.
  - verify: `jq -e '.config["sort-packages"]==true' composer.json`
- **[MUST]** `minimum-stability-stable` — Leave minimum-stability UNSET (defaults to stable). Only if a require-dev dependency forces a looser value, set minimum-stability:dev AND prefer-stable:true together; never the former without the latter. Control dev-stability inside CI (composer config) instead of in the published manifest.
  - verify: `jq -e 'if (.["minimum-stability"]//"stable")!="stable" then .["prefer-stable"]==true else true end' composer.json`
- **[MUST]** `psr4-src-and-autoload-dev` — Map a single PSR-4 namespace to src/ (never the repo root, never namespace mapped to ""), and register the test namespace via a separate autoload-dev PSR-4 mapping to tests/. Do NOT hide tests with exclude-from-classmap.
  - verify: `jq -e '(.autoload["psr-4"]|to_entries|all(.value|test("src/?$"))) and (.["autoload-dev"]["psr-4"]!=null)' composer.json`
- **[MUST]** `gitattributes-export-ignore` — Ship a .gitattributes that export-ignores every dev artefact: /tests, /docs, /.github, phpunit.xml.dist, phpstan*.neon*, .php-cs-fixer*, .editorconfig, .gitattributes, .gitignore, infection.json5 and any CI/tooling dotfiles, so prefer-dist archives stay lean.
  - verify: `test -f .gitattributes && grep -Eq '/?tests.*export-ignore' .gitattributes && grep -Eq 'phpunit.*export-ignore' .gitattributes`
- **[SHOULD]** `composer-normalize-gate` — Keep composer.json canonically ordered and run ergebnis/composer-normalize --dry-run as a CI check (alongside composer validate --strict) so the manifest never drifts from a deterministic shape.
  - verify: `grep -rqE 'composer-normalize' .github/workflows/ composer.json || echo 'composer validate --strict alone is the minimum gate'`
- **[SHOULD]** `conflict-and-suggest-blocks` — Declare conflict ranges for dependency versions you have verified incompatible, and a suggest block describing every optional runtime integration with actionable why/when text.
  - verify: `jq -e '(.conflict!=null) or (.suggest!=null)' composer.json`
- **[SHOULD]** `allow-plugins-explicit` — Explicitly list trusted Composer plugins under config.allow-plugins (symfony/flex, phpstan/extension-installer, symfony/runtime as needed) so CI runs non-interactively.
  - verify: `jq -e '.config["allow-plugins"]!=null' composer.json`
- **[SHOULD]** `branch-alias` — Declare extra.branch-alias mapping the dev branch to a version (e.g. {"dev-main":"1.0.x-dev"}) so consumers can require the dev branch by version constraint.
  - verify: `jq -e '.extra["branch-alias"]!=null' composer.json`
- **[SHOULD]** `composer-scripts` — Define composer scripts for common dev tasks (at minimum test; ideally phpstan, cs, cs-fix) plus scripts-descriptions for human-readable help.
  - verify: `jq -e '.scripts.test!=null' composer.json`
- **[SHOULD]** `no-committed-lockfile` — Do not commit composer.lock for a library/bundle; add it to .gitignore (optionally set config.lock:false). Libraries must resolve against the consumer's constraints.
  - verify: `test ! -f composer.lock || grep -q 'composer.lock' .gitignore`
- **[SHOULD]** `funding-yml` — Provide funding channels via .github/FUNDING.yml (GitHub Sponsors / Tidelift / custom).
  - verify: `test -f .github/FUNDING.yml`

## SECURITY

- **[MUST]** `security-md-private-reporting` — Ship a SECURITY.md (repo root or .github/) that, beyond a three-line stub, names a private disclosure channel (a dedicated security email AND/OR GitHub Private Vulnerability Reporting), explicitly forbids public issue reporting for vulnerabilities, and lists supported/maintained version lines. Enabling GitHub Private Vulnerability Reporting and referencing its URL is SHOULD; a non-stub policy with a private channel is MUST.
  - verify: `f=SECURITY.md; [ -f "$f" ] || f=.github/SECURITY.md; test -f "$f" && grep -iqE 'private|do not (open|publish|report)|vulnerability reporting|supported' "$f" && test "$(wc -l < "$f")" -ge 5`
- **[MUST]** `deny-by-default-and-debug-off` — Every config node that widens a security boundary (allowed origins/hosts/extensions, doctype/entity allowlists, credentials, permissive locators) MUST default to the closed/empty/deny state requiring explicit opt-in, and validate illegal combinations at compile time. Bind every data collector, query/SQL logger and profiler panel to %kernel.debug% (default off in production). Name risky opt-ins explicitly (e.g. RISKY_INLINE_RENDER=false, *_insecure).
  - verify: `! test -f src/DependencyInjection/Configuration.php || grep -qE 'defaultFalse\(\)|defaultValue\(\[\]\)|%kernel.debug%|\$this->debug' src/DependencyInjection/Configuration.php`
- **[MUST]** `twig-escape-by-default` — All Twig templates MUST rely on auto-escaping for any value that can contain user/entity data; never apply |raw to untrusted data. Any HTML-safe output MUST be double-gated behind an explicit opt-in (a bundle option AND a per-item flag), and is_safe markers must only cover pre-built markup.
  - verify: `! ls templates/ src/Resources/views/ 2>/dev/null | head -1 || ! grep -rnE '\|\s*raw' templates/ src/Resources/views/ 2>/dev/null | grep -viqE 'json_encode|is_safe|allow_safe'`
- **[MUST]** `json-in-html-hex-encode` — When embedding JSON into an HTML/script context, encode with json_encode flags JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT (i.e. |json_encode(>=63)) before |raw, or use a dedicated safe-embed function, to prevent </script> breakout.
  - verify: `! grep -rqlE 'json_encode.*\|\s*raw' templates/ 2>/dev/null || grep -rnE 'json_encode\(([0-9]+)\)\s*\|\s*raw' templates/ | grep -qE 'json_encode\((6[3-9]|[7-9][0-9]|[0-9]{3})\)'`
- **[MUST]** `html-encode-reflected-input` — Any request-derived value reflected into an HTTP response body (error messages, echoed header/param names) MUST be encoded with htmlspecialchars()/htmlentities() using ENT_QUOTES and the UTF-8 charset.
  - verify: `! grep -rqlE 'request|getHeader|->query|->request->get' src/EventListener src/Controller 2>/dev/null || grep -rqE 'htmlspecialchars|htmlentities' src/`
- **[MUST]** `path-traversal-and-ssrf-defense` — Any bundle resolving a filesystem path or URL from user input MUST canonicalize with realpath() and verify the result is contained within an allowed root, MUST reject inputs containing '../' before resolution, and MUST reject arbitrary external URLs unless explicitly allowlisted (SSRF). Sign runtime URLs with hash_hmac SHA-256 where applicable.
  - verify: `! grep -rqlE 'realpath|file_get_contents\(\$|fopen\(\$|Locator|StreamLoader' src/ 2>/dev/null || grep -rqE 'realpath\(|str_starts_with|hash_hmac|\.\./' src/`
- **[MUST]** `escape-dynamic-query-input` — User-supplied values interpolated into DQL/SQL/regex/identifiers MUST be escaped with the appropriate primitive: parameter binding (->setParameter) for queries, preg_quote() for regex, and identifier escaping (quoteIdentifier / escapeDqlAlias) for aliases — never raw string concatenation.
  - verify: `! grep -rqlE 'createQuery|->andWhere|preg_match|DQL|QueryBuilder' src/ 2>/dev/null || grep -rqE 'preg_quote\(|escapeDqlAlias|->setParameter\(|quoteIdentifier' src/`
- **[MUST]** `csrf-on-state-changing-actions` — Any controller action or form the bundle exposes that performs a state-changing/destructive operation (delete, toggle, batch, auth submission) MUST validate a CSRF token (isCsrfTokenValid() or a CsrfTokenBadge on the Passport).
  - verify: `! grep -rqlE 'Controller|FormType|delete|->submit' src/ 2>/dev/null || grep -rqE 'isCsrfTokenValid|CsrfTokenBadge|csrf_token\(' src/ templates/`
- **[MUST]** `secure-cookie-and-crypto-defaults` — Any cookie the bundle sets MUST default to httpOnly=true, secure=true (or 'auto'/request-HTTPS-derived) and an explicit SameSite. Use vetted crypto only: hash_hmac SHA-256 for signing, lcobucci/jwt v5 with explicit SignedWith + valid-at constraints for JWTs (declare ext-openssl a hard require). Never hand-roll token parsing/signature checks. Disable XML external entities by default (LIBXML_NONET / external_entities=false / empty deny-all doctype allowlist) when parsing user XML.
  - verify: `! grep -rqlE 'Cookie|setcookie|JWT|libxml|simplexml|external_entit' src/ 2>/dev/null || grep -rqE 'httpOnly|sameSite|hash_hmac|SignedWith|external_entities|LIBXML_NONET' src/ src/DependencyInjection/Configuration.php`
- **[MUST]** `no-secrets-in-source` — Commit no real keys, passphrases, tokens or passwords to source; signing keys and secrets MUST come from env vars (env(resolve:...)) or %kernel.secret%, and docs MUST show the env-var pattern. Dummy/fixture keys used only by tests/ are exempt and SHOULD be obviously non-production (named *.test, 'CHANGE_ME', or under tests/Fixtures).
  - verify: `! grep -rnIE '(secret|passphrase|password|api[_-]?key|private[_-]?key)\s*[:=]\s*[\x27"][A-Za-z0-9/+=_-]{12,}' src/ config/ --include='*.php' --include='*.yaml' 2>/dev/null | grep -viqE 'env\(|%kernel.secret%|getenv|example|CHANGE|test'`
- **[SHOULD]** `token-revocation-and-access-control` — Bundles issuing auth/authorization tokens SHOULD provide a revocation mechanism (a PSR-6 blocklist keyed by JTI with expiry-aware TTL) and replay protection (reject already-used one-time codes). Bundles exposing protected resources SHOULD use Symfony voters / ExpressionLanguage (security/securityPostDenormalize expressions) rather than ad-hoc role checks, and guard identity access behind an authentication check (IS_AUTHENTICATED_REMEMBERED) before consuming the token.
  - verify: `! grep -rqlE 'Token|Authenticator|Voter|firewall' src/ 2>/dev/null || grep -rqE 'Blocklist|BlockedToken|CodeReuse|jti|JTI|VoterInterface|ExpressionLanguage|IS_AUTHENTICATED' src/`
- **[SHOULD]** `security-regression-tests` — Encode each security control as an explicit test: CSRF rejection, voter denials, path-traversal rejection, output-escaping behavior, deny-by-default config rejection, and reflected-input encoding. Security guarantees that are not tested silently regress.
  - verify: `find tests/ -iname '*Security*' -o -iname '*Voter*Test*' -o -iname '*Csrf*Test*' 2>/dev/null | head -1 || grep -rniqE 'traversal|csrf|access denied|escape|deny' tests/`
- **[SHOULD]** `composer-audit-ci` — Run `composer audit` as a CI gate; any temporarily-accepted advisory MUST be tracked explicitly in config.audit.ignore with the advisory ID and a justification, never silently skipped.
  - verify: `grep -rqE 'composer audit' .github/workflows/`

## STATIC ANALYSIS

- **[MUST]** `phpstan-level-6-min-8-target` — Configure PHPStan at level 6 MINIMUM, with level 8 the target for a greenfield bundle and level max the aspiration, in phpstan.dist.neon analysing src/ (and tests/ where practical), with extension-installer + phpstan-symfony (containerXmlPath -> compiled test container) + phpstan-strict-rules + phpstan-deprecation-rules + phpstan-phpunit. Ship NO baseline (or an empty one); keep reportUnmatchedIgnoredErrors at its default (true). If suppression is unavoidable, use a scoped inline @phpstan-ignore <identifier> with a comment, never a growing baseline of real logic errors.
  - verify: `F=$(ls phpstan.dist.neon phpstan.neon.dist 2>/dev/null); [ -n "$F" ] && grep -hqE 'level:\s*(6|7|8|9|max)' $F && grep -hqE 'phpstan-strict-rules|strict-rules' $F && (test ! -f phpstan-baseline.neon || ! grep -qE 'message:|identifier:' phpstan-baseline.neon) && ! grep -hqE 'reportUnmatchedIgnoredErrors:\s*false' $F`
- **[MUST]** `phpstan-symfony-container-aware` — Enable phpstan/phpstan-symfony with containerXmlPath (or consoleApplicationLoader) pointed at the compiled test container so the analyser understands the service container, service IDs and Symfony APIs rather than treating container-aware code as mixed.
  - verify: `F=$(ls phpstan.dist.neon phpstan.neon.dist 2>/dev/null); [ -n "$F" ] && grep -hqE 'phpstan-symfony|containerXmlPath|consoleApplicationLoader|symfony:' $F`
- **[MUST]** `static-analysis-ci-gate` — Run the analyser as a dedicated, blocking CI job on every push and PR with --error-format=github, warming the Symfony cache/container beforehand when container-aware analysis is enabled. A config that exists but never runs in CI is worthless.
  - verify: `grep -rlqE 'phpstan|psalm' .github/workflows/ && grep -rqE 'error-format=github|phpstan analyse|psalm' .github/workflows/`
- **[SHOULD]** `phpdoc-generics` — Thread PHPStan/Psalm generics (@template, @template-extends, @template-implements, @phpstan-type / @phpstan-import-type for complex array shapes) through type-parametric public APIs (repositories, collections, pagination, providers/processors) so consumers and the analyser track concrete types end-to-end.
  - verify: `grep -rqE '@template|@phpstan-type|@phpstan-import-type|@implements|@extends' src/`
- **[SHOULD]** `isolate-dev-tools` — Pin static-analysis and CS tools in isolated tools/<tool>/composer.json sub-projects (or a tools manager) so their transitive dependencies never pollute the bundle autoloader or constrain consumer resolution. If kept in root require-dev, accept the resolver coupling consciously.
  - verify: `ls tools/*/composer.json 2>/dev/null | head -1 || jq -e '.["require-dev"]["phpstan/phpstan"]!=null' composer.json`

## TESTING

- **[MUST]** `phpunit-modern-version` — Require phpunit/phpunit ^10.5 || ^11.5 || ^12 in require-dev (OR depend on symfony/phpunit-bridge ^7.x when you need the bridge's deprecation grouping), ship phpunit.xml.dist whose schema location matches the installed major (prefer vendor/phpunit/phpunit/phpunit.xsd), and use the modern <source>/<coverage> blocks and PHP-attribute metadata (#[DataProvider]/#[Test]/#[Group]/#[CoversClass]) — never legacy @dataProvider/@covers/@group docblocks or <filter><whitelist>.
  - verify: `(grep -qE '"phpunit/phpunit"' composer.json && grep -E '"phpunit/phpunit"' composer.json | grep -qE '1[0-2]') || grep -qE '"symfony/phpunit-bridge"' composer.json; ! grep -rqE '@dataProvider|@covers|@group|<whitelist>' tests/ phpunit.xml.dist 2>/dev/null`
- **[MUST]** `deprecation-as-error-tests` — Fail the test run on the bundle's own deprecations: with native PHPUnit 11/12 set failOnDeprecation=true, failOnPhpunitDeprecation=true, failOnWarning=true, failOnRisky=true and <source ignoreSuppressionOfDeprecations=true>; or with symfony/phpunit-bridge set SYMFONY_DEPRECATIONS_HELPER=max[self]=0. Track transitional deprecations in an auditable baseline/ignore file plus surgical #[IgnoreDeprecations] — never a blanket weakening.
  - verify: `grep -E 'failOnDeprecation="true"|max\[self\]=0' phpunit.xml.dist`
- **[MUST]** `split-unit-functional-suites` — Split phpunit.xml.dist into at least two testsuites (fast pure-unit + slower kernel/functional) and mirror the split in tests/ (tests/Unit, tests/Functional) so each layer runs independently in CI.
  - verify: `test $(grep -cE '<testsuite' phpunit.xml.dist) -ge 2`
- **[MUST]** `di-extension-compile-test` — Provide DependencyInjection tests that compile a real ContainerBuilder with the Extension loaded and assert on service definitions, arguments, tags and aliases (matthiasnoback/symfony-dependency-injection-test AbstractExtensionTestCase, or a bare ContainerBuilder->compile()). Test every compiler pass in isolation including error paths (missing service, wrong interface) asserting the expected exception. Test the Configuration TreeBuilder by processing valid+invalid input.
  - verify: `grep -rlqE 'AbstractExtensionTestCase|new ContainerBuilder|->compile\(\)' tests/`
- **[MUST]** `microkernel-test-kernel` — Ship a minimal programmable test kernel using MicroKernelTrait (not a full app skeleton) that boots the bundle for integration tests, isolating cache/log dirs under sys_get_temp_dir() with a unique id per kernel, and accepting per-test extra bundles/config/routes/services in its constructor so one kernel covers many configurations. For HTTP-exposing bundles, write functional tests with WebTestCase/ApiTestCase making real requests through the browser-kit client.
  - verify: `grep -rlqE 'MicroKernelTrait' tests/ && grep -rqE 'sys_get_temp_dir' tests/ && { ! ls src/Controller/*.php >/dev/null 2>&1 || grep -rlqE 'WebTestCase|ApiTestCase|KernelBrowser|createClient' tests/; }`
- **[MUST]** `coverage-driver-and-upload` — Collect coverage with pcov (or xdebug) restricted to src/ via the <source>/<coverage> filter and upload to Codecov or Coveralls from a dedicated CI job; merge per-cell artifacts in one aggregator job when running a matrix.
  - verify: `grep -rqE 'codecov|coveralls|coverage-clover|pcov' .github/workflows/`
- **[SHOULD]** `tests-public-via-compiler-pass` — Make private services assertable in container tests via a test-only compiler pass that flips them public (a TestAllPublicCompilerPass) or a test.<id> alias — NEVER by marking production services public. When a final class genuinely must be mocked, use dg/bypass-finals as a PHPUnit bootstrap extension rather than dropping the final keyword.
  - verify: `grep -rlqE 'AllPublic|->setPublic\(true\)|test\.[a-z].*public' tests/ 2>/dev/null || grep -qE 'dg/bypass-finals' composer.json`
- **[SHOULD]** `isolated-db-state` — When tests touch a database, isolate per-test state by wrapping each test in a transaction that is rolled back (dama/doctrine-test-bundle) and generate data with a fixtures factory (zenstruck/foundry or doctrine/doctrine-fixtures-bundle) rather than hand-built rows.
  - verify: `! grep -rqlE 'EntityManager|doctrine' src/ || grep -qE 'dama/doctrine-test-bundle|zenstruck/foundry|doctrine/doctrine-fixtures-bundle' composer.json`
- **[SHOULD]** `mutation-testing` — Run infection/infection in CI against an enforced Mutation Score Indicator threshold (--min-msi / --min-covered-msi) on at least the core src/ namespaces, configured via infection.json5, to verify tests detect logic errors rather than merely execute lines.
  - verify: `test -f infection.json5 -o -f infection.json && grep -qE 'infection/infection' composer.json && grep -rqE 'infection|min-msi' .github/workflows/`
- **[SHOULD]** `ship-test-utilities` — If the bundle defines user-implementable extension points, ship reusable test helpers (abstract TestCase, assertion traits, a test client) under src/Test/ (not tests/) as public, documented API so downstream apps test their integration with minimal boilerplate.
  - verify: `test -d src/Test && grep -rlqE 'abstract class .*TestCase|trait .*(Asserts|Assertions)' src/Test 2>/dev/null | head -1`
- **[MAY]** `executable-docs` — Make documentation examples executable PHPUnit tests (or run doc code blocks in CI) so documented usage cannot silently rot.
  - verify: `grep -rlqE 'extends.*TestCase|PHPUnit' docs/ 2>/dev/null && grep -rqE 'guides|docs' .github/workflows/`

