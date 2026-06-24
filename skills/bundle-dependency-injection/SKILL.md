---
name: bundle-dependency-injection
description: Dependency-injection and configuration best practices for Symfony bundles — AbstractBundle, PHP service config (ContainerConfigurator), autoconfiguration & attributes, tagged iterators/locators, compiler passes, TreeBuilder, prepend, decoration, lazy/reset. Use when wiring a bundle's services, designing extension points, writing config/services.php, a Configuration TreeBuilder, or a compiler pass. Triggers — bundle DI, service definition, autoconfigure, registerForAutoconfiguration, compiler pass, tagged_iterator, TreeBuilder, loadExtension, prependExtension, service decoration.
---

# Bundle DI & configuration

The authoritative rules are in the `symfony-bundle-rubric` skill (dimensions `dependency-injection`
and `configuration`). Highlights and idioms:

## Service definitions — PHP only
Define every service in `config/*.php` with the ContainerConfigurator DSL. `->defaults()->autowire()
->autoconfigure()->private()`. Use `->public()` only on console commands (auto via tag) and rare
fetch-by-id services. Split files per feature and import conditionally:

```php
return static function (ContainerConfigurator $container): void {
    $services = $container->services()->defaults()->autowire()->autoconfigure()->private();
    $services->set(FooManager::class)
        ->arg('$handlers', tagged_iterator('app.handler'))      // priority-ordered
        ->arg('$logger', service('logger')->nullOnInvalid());    // optional dep
    $services->alias(FooManagerInterface::class, FooManager::class); // autowirable public contract
};
```

## Zero-config extension points
Expose extension points as interfaces and register implementations automatically — users never
write tags. Pick ONE mechanism per tag to avoid double-tagging:

```php
$builder->registerAttributeForAutoconfiguration(AsHandler::class,
    static function (ChildDefinition $def, AsHandler $attr): void {
        $def->addTag('app.handler', ['priority' => $attr->priority]);
    });
// or: $builder->registerForAutoconfiguration(HandlerInterface::class)->addTag('app.handler');
```

## Compiler passes
One `final` `@internal` pass per file, guarded by `hasDefinition()/has()`, registered in `build()`
with explicit `PassConfig` type/priority when ordering matters. Throw an actionable
`InvalidConfigurationException` for misconfiguration so it fails at compile time, not runtime.

## Configuration (TreeBuilder)
Every leaf has an explicit default (`defaultValue/defaultTrue/...`), `addDefaultsIfNotSet()`,
`->info()` on every node, `enumNode`/`->values()` and `validate()->ifTrue()->thenInvalid()` for
constraints, `canBeEnabled()/canBeDisabled()` for features. A new bundle MUST boot with zero config —
assert it in a test. Avoid literal `%...%` in defaults (the container reads it as a parameter): use a
neutral placeholder like `{name}`.

## Other levers
- `PrependExtensionInterface` / `AbstractBundle::prependExtension()` to auto-configure other bundles (Twig paths, property_info) for true zero-config.
- `->decorate('id', null, priority)` to wrap services — never legacy `*.class` parameters.
- Abstract parent + `new ChildDefinition('parent.id')` for families of near-identical services.
- `->lazy()` heavy services; tag stateful ones `kernel.reset` (`ResetInterface`) for RoadRunner/Swoole/FrankenPHP.
- Guard optional integrations with `class_exists()/interface_exists()/InstalledVersions::isInstalled()`.

See `CONFLICTS.md` in the rubric skill for the PHP-vs-XML and AbstractBundle-vs-classic decisions.
