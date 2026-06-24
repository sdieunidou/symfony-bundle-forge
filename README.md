<div align="center">

# 🔨 symfony-bundle-forge

**A Claude Code plugin that generates, audits and releases _state-of-the-art_ Symfony bundles.**

[![Claude Code Plugin](https://img.shields.io/badge/Claude_Code-plugin-d97757?logo=anthropic&logoColor=white)](https://docs.claude.com/en/docs/claude-code/plugins)
[![Symfony](https://img.shields.io/badge/Symfony-6.4_·_7.4_·_8.x-000000?logo=symfony&logoColor=white)](https://symfony.com/)
[![PHP](https://img.shields.io/badge/PHP-8.2_→_8.5-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Rubric](https://img.shields.io/badge/rubric-98_rules-2ea44f)](skills/symfony-bundle-rubric/rubric.json)
[![MUST coverage](https://img.shields.io/badge/skeleton-57%2F57_MUST-2ea44f)](skeleton/)
[![PHPStan](https://img.shields.io/badge/PHPStan-level_8-blue)](skeleton/phpstan.dist.neon)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)

</div>

---

`symfony-bundle-forge` encodes a **98-rule canonical rubric** — distilled from a deep, multi-expert
analysis of the **15 most-used community Symfony bundles** and hardened by an adversarial review —
into a Claude Code plugin. It scaffolds a brand-new bundle that **passes 57/57 MUST rules out of the
box** (and the real toolchain: PHPUnit, PHPStan level 8, php-cs-fixer, `composer validate`), audits
any bundle against the rubric, and gates releases.

> Target: **Symfony 6.4 LTS · 7.4 LTS · 8.x**, **PHP 8.2+** (the CI matrix runs 8.2 → 8.4, with 8.5 as it stabilises).

## ✨ Why

Starting a Symfony bundle "the right way" means getting ~50 interlocking things right — `AbstractBundle`,
PHP service config, autoconfiguration, a zero-config `TreeBuilder`, a compiler pass, a `MicroKernelTrait`
test kernel, a PHP×Symfony CI matrix with Flex pinning, `.gitattributes` export-ignore, deprecation
contracts, a security policy, docs… Most bundles get a chunk of it right and a chunk wrong.
This plugin captures **what the best bundles actually do** (api-platform, maker, EasyAdmin, DoctrineBundle,
Lexik, scheb…) and makes it the default — and **deterministic**: a generated bundle is a real, tested,
green reference implementation, not an LLM reconstruction.

## 📦 Installation

`symfony-bundle-forge` is a Claude Code plugin. Add the marketplace and install:

```text
/plugin marketplace add sdieunidou/symfony-bundle-forge
/plugin install symfony-bundle-forge@symfony-bundle-forge
```

Or clone and add it as a local marketplace:

```bash
git clone https://github.com/sdieunidou/symfony-bundle-forge.git
# then, in Claude Code:
/plugin marketplace add ./symfony-bundle-forge
/plugin install symfony-bundle-forge@symfony-bundle-forge
```

The standalone scripts (generator + auditor) work with plain PHP 8.2+, no Claude Code required:

```bash
php scripts/new-bundle.php --vendor=Acme --name=Greeting --target=./acme-greeting-bundle
php scripts/audit.php ./acme-greeting-bundle
```

## 🚀 Commands

| Command | What it does |
|---|---|
| `/forge:new <Vendor> <Name> ["desc"]` | Scaffold a complete, rubric-compliant bundle, audit it, optionally adapt the example feature to your domain and verify with the real toolchain. |
| `/forge:audit [path]` | Score a bundle against the 98 rules (MUST / SHOULD / MAY), triage gaps vs not-applicable, and offer fixes. |
| `/forge:release-check [path]` | Pre-release gate: rubric MUST audit **plus** `composer validate` + PHPStan + CS + PHPUnit + release hygiene. |
| `/forge:explain <rule\|topic>` | Explain any rule or dimension with rationale, the exact verification, and which reference bundles prove it. |

## 🧠 Skills (auto-invoked)

| Skill | Scope |
|---|---|
| `symfony-bundle-rubric` | The single source of truth: 98 rules, scaffold spec, and the 14 resolved design conflicts. |
| `scaffolding-a-bundle` | Generating and adapting the golden skeleton; the token scheme; baked-in gotchas. |
| `bundle-dependency-injection` | AbstractBundle, PHP service config, autoconfiguration, tagged iterators, compiler passes, TreeBuilder. |
| `bundle-testing` | PHPUnit/phpunit-bridge, deprecations-as-errors, the test kernel, DI compile tests, the three risky-test gotchas. |
| `bundle-ci-cd` | The PHP×Symfony×deps matrix, Flex pinning, separate required checks, SHA-pinned actions, releases. |
| `bundle-security` | SECURITY.md, deny-by-default, XSS/CSRF/SSRF/path-traversal/XXE defenses, secrets, `composer audit`. |
| `bundle-release` | composer.json hygiene, SemVer & BC promise, deprecation cycles, CHANGELOG/UPGRADE, Flex recipe. |

## 🤖 Agents

- **`bundle-architect`** — designs/reviews a bundle's architecture against the rubric, citing rule ids and evidence bundles.
- **`bundle-auditor`** — runs the scorer + real tools and returns a prioritised, evidence-grounded compliance report.

## 🏗️ What the generator produces

A complete bundle (50 files) demonstrating **every** pattern, already green:

```
src/                AbstractBundle · Contracts (@api interfaces) · #[As*] attribute · Manager
                    · built-in strategies · final @internal compiler pass · #[AsCommand] · Exceptions
config/             services.php · console.php   (PHP ContainerConfigurator DSL, no XML/YAML)
tests/              TestKernel (MicroKernelTrait) · Unit · Functional (KernelTestCase) · DI ContainerTest
.github/workflows/  ci (matrix+Flex) · static-analysis · coding-standards · docs · mutation  + dependabot
docs/               index · installation · configuration (reference) · extending · commands · testing  (RST)
composer.json  phpunit.xml.dist  phpstan.dist.neon  .php-cs-fixer.dist.php  .editorconfig  .gitattributes
infection.json5  .doctor-rst.yaml  .symfony.bundle.yaml  translations/  LICENSE  README  CHANGELOG  UPGRADE
CONTRIBUTING  SECURITY
```

```text
$ php scripts/audit.php ./acme-greeting-bundle
  MUST   : 57/57
  SHOULD : 30/38            # the rest are genuinely N/A (Twig, HTTP, DB, monorepo, …)
  Score pondéré : 92.8 %
  Verdict : État de l'art — tous les MUST passent
```

## 🧪 Worked example — an avatar bundle, from idea to the community

A real, recurring Symfony need: building **avatar URLs** (Gravatar, initials, …) for user profiles.
Here is the full path. _Every step below was actually run and measured with this plugin._

**1 · Scaffold**

```text
/forge:new Acme Avatar "Generate avatar URLs from pluggable providers (Gravatar, initials, …)"
```

The generator emits 50 files; the immediate audit reports **57/57 MUST**.

**2 · Adapt the example to the domain.** The skeleton ships a *greeting* reference; `/forge:new`
adapts it to avatars while preserving the architecture — `AvatarProviderInterface` (extension point) +
`#[AsAvatarProvider]` attribute + `AvatarUrlGenerator` (public `@api` service) + a `final @internal`
compiler pass that validates the default style at compile time + an `acme_avatar:diagnose` command +
a zero-config `TreeBuilder` (`default_style`, `default_size` with `min`/`max`, a `gravatar_fallback`
enum). Built-in providers: Gravatar and UI-Avatars.

```php
use Acme\AvatarBundle\Contracts\AvatarUrlGeneratorInterface;

public function __construct(private readonly AvatarUrlGeneratorInterface $avatars) {}
// ...
$this->avatars->url('ada@example.com');                // https://www.gravatar.com/avatar/…?s=80&d=identicon
$this->avatars->url('Ada Lovelace', 128, 'initials');  // https://ui-avatars.com/api/?name=Ada%20Lovelace&size=128
```

Adding a provider is one attribute — no service config:

```php
#[AsAvatarProvider(style: 'dicebear', priority: 10)]
final class DiceBearProvider implements AvatarProviderInterface { /* getStyle(): string; url(...): string */ }
```

**3 · Measure (run for real)**

```text
$ php bin/console acme_avatar:diagnose ada@example.com
  gravatar (default)   https://www.gravatar.com/avatar/3e3417d7…?s=80&d=identicon
  initials             https://ui-avatars.com/api/?name=ada%40example.com&size=80

$ composer test && composer phpstan && composer cs
  PHPUnit : OK — 10 tests, 29 assertions          (exit 0)
  PHPStan : level 8 — No errors                   (exit 0)
  CS      : 0 files to fix                         (exit 0)

$ /forge:audit
  MUST 57/57 · weighted 92.8 % · État de l'art
```

**4 · Release & ship to the community**

```text
/forge:release-check          # rubric MUST + composer validate + PHPStan + CS + PHPUnit + hygiene
git init && git add -A && git commit -m "Initial release" && git tag v1.0.0
git remote add origin git@github.com:acme/avatar-bundle.git && git push -u origin main --tags
```

- **Packagist** — submit the GitHub URL and enable the auto-update webhook. The `composer.json`
  already carries `type: symfony-bundle`, an SPDX license, rich metadata and an `extra.branch-alias`.
- **Flex recipe** — open a PR to [`symfony/recipes-contrib`](https://github.com/symfony/recipes-contrib)
  with a `manifest.json` that registers the bundle and drops a default `config/packages/acme_avatar.yaml`,
  for zero-config installs.
- **Docs** — the generated `docs/` (RST) publishes on symfony.com via the shipped `.symfony.bundle.yaml`.

> The plugin itself is validated headless: `claude -p "/forge:new …" --plugin-dir .` generates a
> 57/57-MUST bundle, and `claude -p "/forge:audit …"` scores it — both verified end-to-end.

## 📐 The rubric in one screen

15 dimensions: **architecture · dependency-injection · configuration · code-style · static-analysis ·
testing · ci-cd · packaging-versioning · documentation · dx-recipes · deprecations · security ·
internationalization · frontend-assets · modern-php**. The spine:

- **AbstractBundle** with inline `configure()`/`loadExtension()` (classic `final` Bundle only for Security factories / PassConfig ordering).
- **PHP service config** only; **zero-config extension points** via attributes + autoconfiguration (users never write tags).
- Public API = **`@api` interfaces**; impls `final` + `@internal`; each public interface aliased for autowiring.
- **PHPStan ≥ 6 (8 target)**, container-aware, no baseline; **PHPUnit** deprecations-as-errors with a MicroKernel test kernel.
- **CI matrix** PHP 8.2–8.4 × Symfony 6.4/7.4/8.0 × lowest/highest with Flex pinning and separate required checks.
- Packaging: `type: symfony-bundle`, `php: ">=8.2"`, `symfony/*: "^6.4 || ^7.0 || ^8.0"`, `.gitattributes export-ignore`, branch-alias.

Every rule carries an exact `verification` and the reference bundles that prove it — see
[`skills/symfony-bundle-rubric/rubric.md`](skills/symfony-bundle-rubric/rubric.md) and the 14 resolved
tensions in [`CONFLICTS.md`](skills/symfony-bundle-rubric/CONFLICTS.md).

## 🔬 How the rubric was built

1. Cloned the 15 most-used community bundles.
2. A multi-agent workflow extracted grounded practices per bundle (15 analysts), synthesised them
   through 10 expert lenses, then ran a **reconcile → adversarial critic → finalise** debate that
   re-verified every contested claim against the code on disk (it caught and removed a fabricated
   "mutation-testing" evidence set, corrected the PHPStan-level and deprecation-contract claims, and
   added the i18n / frontend-assets dimensions).
3. The result was encoded as a machine-checkable rubric and **validated by generating a bundle that
   passes 57/57 MUST and the full real toolchain** — fixing the templates _and_ a dozen buggy
   verification commands until both were green.

## 🗂️ Repository layout

```
.claude-plugin/   plugin.json · marketplace.json
commands/         new · audit · release-check · explain
agents/           bundle-architect · bundle-auditor
skills/           symfony-bundle-rubric (+ rubric.json/.md, SCAFFOLD, CONFLICTS) · scaffolding · 5 dimension skills
scripts/          new-bundle.php (generator) · audit.php (scorer)
skeleton/         the golden, rubric-compliant reference bundle (tokenised)
```

## 🤝 Contributing

Issues and PRs welcome. The rubric is the contract: a change to a rule must update `rubric.json`
(with a verification) and keep `php scripts/audit.php skeleton-generated-bundle` green.

## 📄 License

[MIT](LICENSE).

<div align="center"><sub>Built with a multi-agent analysis of the Symfony bundle ecosystem · forge bundles, not boilerplate.</sub></div>
