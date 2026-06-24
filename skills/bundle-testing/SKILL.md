---
name: bundle-testing
description: Testing & QA for Symfony bundles — PHPUnit 10.5/11/12 or phpunit-bridge, deprecations-as-errors, Unit + Functional + DI-compile suites, a MicroKernelTrait test kernel, container/extension tests, coverage, mutation testing. Use when writing or fixing a bundle's tests, phpunit.xml.dist, a test kernel, DI compile tests, or making the suite green on the latest Symfony. Triggers — bundle tests, phpunit bundle, TestKernel, MicroKernelTrait, KernelTestCase, AbstractExtensionTestCase, failOnDeprecation, infection, container test.
---

# Bundle testing

Authoritative rules: `symfony-bundle-rubric` skill, dimension `testing`. Key practices and the
hard-won gotchas (already solved in the skeleton):

## Layout
- `phpunit.xml.dist` with ≥2 testsuites: `unit` (`tests/Unit`) and `functional` (`tests/Functional` + `tests/DependencyInjection`).
- `tests/Unit/*` — pure logic, no container.
- `tests/Functional/*` — boot the bundle via a `MicroKernelTrait` `TestKernel`, assert wiring + a zero-config boot.
- `tests/DependencyInjection/ContainerTest` — build a real `ContainerBuilder`, load the extension, `->compile()`, assert definitions/aliases/tags and that bad config throws.

## Deprecations are errors
Use the Symfony PHPUnit bridge and fail only on the bundle's OWN deprecations (tolerating transitive
vendor ones across the Symfony matrix):

```xml
<extensions><bootstrap class="Symfony\Bridge\PhpUnit\SymfonyExtension"/></extensions>
<php><server name="SYMFONY_DEPRECATIONS_HELPER" value="max[self]=0"/></php>
```
(Native `failOnDeprecation="true"` is the alternative when you pin a single Symfony version.)

## The test kernel
```php
final class TestKernel extends Kernel {
    use MicroKernelTrait;
    public static array $config = [];                 // set before bootKernel() for per-test config
    public function registerBundles(): iterable { yield new FrameworkBundle(); yield new MyBundle(); }
    public function getProjectDir(): string { return $this->tempDir(); } // keep config/reference.php out of src
    public function getCacheDir(): string { return $this->tempDir().'/cache'; }
    protected function build(ContainerBuilder $c): void { $c->addCompilerPass(new TestAllPublicCompilerPass()); }
}
```

## Three gotchas you must keep solved
1. **`symfony/runtime` in `require-dev`** — otherwise `FrameworkBundle::boot()` registers an error
   handler it never restores and every kernel test is flagged *risky* ("did not remove its own exception handlers").
2. **Scope the AllPublic pass to your namespace** — flipping *all* aliases public breaks the build on
   the framework's conditional aliases (e.g. `database_connection` without Doctrine).
3. **Override `getProjectDir()`** to a temp dir so `config/reference.php` is not dumped into the bundle.

## Reach further (SHOULD/MAY differentiators)
- `infection/infection` with an enforced `--min-msi` (no corpus bundle ships it — pure upside).
- Ship reusable `src/Test/` helpers (abstract TestCase + assertion trait) for consumers.
- `dama/doctrine-test-bundle` + `zenstruck/foundry` for DB-touching bundles.
- Upload coverage (pcov → Codecov) from a dedicated CI job.
