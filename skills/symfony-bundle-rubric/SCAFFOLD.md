# Spec de scaffold — Arborescence d'un bundle état-de-l'art

| Niveau | Chemin | Rôle | Indication de contenu |
|---|---|---|---|
| MUST | `.editorconfig` | Save-time whitespace/EOL normalisation. | root=true; [*] charset/lf/final-newline/trim; per-type indent for [*.php],[*.{yaml,yml}],[*.xml],[*.{json,md}],[*.neon],[*.rst]. |
| MUST | `.gitattributes` | Lean dist archives. | export-ignore /tests /docs /.github phpunit.xml.dist phpstan*.neon* .php-cs-fixer* .editorconfig .gitattributes .gitignore infection.json... |
| MUST | `.github/dependabot.yml` | Automated dependency/action updates. | package-ecosystem composer AND github-actions, grouped. |
| MUST | `.github/workflows/` | Separated, requireable CI gates. | ci.yml (PHP 8.2-8.4 x Symfony 6.4/7.x/8.0 x lowest/highest + dev allow_failure, flex pinning, fail-fast:false, composer validate --strict... |
| MUST | `.php-cs-fixer.dist.php` | Coding-standards config. | @Symfony + @Symfony:risky + @PHP82Migration; declare_strict_types, ordered_imports, global_namespace_import, native_function_invocation, ... |
| MUST | `.symfony.bundle.yaml` | Publish docs on symfony.com and track compatibility. | doc_dir: docs; maintained_branches list. |
| MUST | `CHANGELOG.md` | Offline-auditable change history. | Keep a Changelog format. |
| MUST | `LICENSE` | License text matching the SPDX identifier. | MIT license text. |
| MUST | `README.md` | Thin onboarding entrypoint. | <250 lines: badges, one-paragraph description, Symfony/PHP compatibility table, minimal quick-start, link to docs. No full config reference. |
| MUST | `SECURITY.md` | Vulnerability disclosure policy. | >=5 lines: supported-version table, private channel (GitHub Private Vulnerability Reporting URL + security email), explicit no-public-iss... |
| MUST | `UPGRADE.md (and UPGRADE-x.y.md per major)` | BC-break upgrade guidance. | Before/after code for every breaking change; record security fixes. |
| MUST | `composer.json` | Package manifest: identity, constraints, autoload, packaging hygiene. | type:symfony-bundle; license:MIT; description+homepage+authors+>=3 keywords; require php:>=8.2, symfony/*:^6.4//^7.0//^8.0, AND a machine... |
| MUST | `config/services.php` | PHP ContainerConfigurator service definitions. | static closure(ContainerConfigurator $c); ->defaults()->private(); ->alias(Interface::class, id); nullOnInvalid() for optional deps; lazy... |
| MUST | `docs/index.rst` | Documentation index + per-topic pages. | RST; index + installation + configuration reference (config-block YAML/XML/PHP, versionadded) + per-extension-point pages + tests page; l... |
| MUST | `phpstan.dist.neon` | Static analysis config. | level 6 minimum / 8 target / max aspiration; includes phpstan-symfony (containerXmlPath->compiled test container) + strict-rules + deprec... |
| MUST | `phpunit.xml.dist` | Test configuration with deprecation-as-error. | Schema matches installed PHPUnit major; >=2 testsuites; failOnDeprecation/failOnWarning/failOnRisky=true; <source> with ignoreSuppression... |
| MUST | `src/<Vendor><Name>Bundle.php` | The sealed bundle entrypoint. | final (keyword OR /** @final */) class extending AbstractBundle with $extensionAlias; configure(DefinitionConfigurator) and loadExtension... |
| MUST | `src/Contracts/ (or interfaces at src root)` | The public API surface as interfaces, positively marked @api. | One interface per extension point (FooInterface, NamerInterface...); each aliased to its concrete service for autowiring; each intentiona... |
| MUST | `tests/TestKernel.php` | Minimal programmable MicroKernel test kernel. | MicroKernelTrait; constructor accepts extra bundles/config/routes; unique temp cache/log dir per instance. |
| MUST | `tests/Unit/ and tests/Functional/` | Split test suites. | Unit: pure logic + DI extension/compiler-pass compile tests (AbstractExtensionTestCase) + a zero-config-boot test. Functional: MicroKerne... |
| SHOULD | `.github/FUNDING.yml` | Sponsorship surface. | GitHub Sponsors / Tidelift / custom. |
| SHOULD | `CONTRIBUTING.md` | Contributor entrypoint + BC policy. | Local setup, how to run composer scripts (test/phpstan/cs), strict_types requirement, and a written backward-compatibility / SemVer polic... |
| SHOULD | `assets/ and public/` | Frontend assets via AssetMapper/UX (only if the bundle ships JS/CSS/Stimulus). | Stimulus controllers + CSS under assets/; AssetMapper importmap entry or stimulus-bundle controllers.json; Twig/TwigComponent render help... |
| SHOULD | `infection.json5` | Mutation-testing config (the corpus-beating differentiator — no corpus bundle ships it). | source:src/; enforced --min-msi / --min-covered-msi threshold; run in CI. |
| SHOULD | `src/Attribute/` | Bundle-specific PHP 8 attributes for zero-config registration. | #[AsFoo] attributes with #[\Attribute], constructor property promotion, named-argument validation throwing InvalidArgumentException; wire... |
| SHOULD | `src/DependencyInjection/` | DI infrastructure (only if classic Bundle split is retained; AbstractBundle keeps this inline). | Configuration.php (final @internal, TreeBuilder with addDefaultsIfNotSet/->info/enumNode/validate, deny-by-default security nodes, %kerne... |
| SHOULD | `src/DependencyInjection/Compiler/` | One single-responsibility compiler pass per file. | Each pass final @internal, guards hasDefinition()/has(), uses abstract_arg() placeholders; only present if the bundle needs compile-time ... |
| SHOULD | `src/Enum/` | Backed enums for fixed option sets. | PHP 8.1 string/int-backed enums replacing const-classes for constrained values. |
| SHOULD | `tests/Compiler/TestAllPublicCompilerPass.php` | Make private services assertable in container tests without leaking production publics. | Test-only pass flipping services public (or test.<id> aliases) registered in the test kernel; pair with dg/bypass-finals BypassFinalExten... |
| SHOULD | `tools/<tool>/composer.json` | Isolated dev-tool dependencies. | Separate composer.json per analysis/CS tool so their deps never pollute the bundle autoloader or consumer resolution (maker pattern). |
| SHOULD | `translations/<Name>Bundle.en.xliff` | Translation catalogs (only if the bundle emits user-facing strings). | XLIFF 2.0 (or PHP-array) catalogs named <Domain>.<locale> with a bundle-specific domain and an English source; ICU MessageFormat for plur... |
| MAY | `src/Test/` | Reusable test utilities shipped as public API. | Abstract<Name>TestCase + assertion trait + optional test kernel so consumers test their integration; documented in docs/tests.rst. Use dg... |
| MAY | `templates/` | Root-level Twig templates (if any). | Auto-escaped; raw only behind double-gated opt-in; JSON-in-HTML hex-encoded; thin AbstractExtension + RuntimeExtensionInterface split for... |
