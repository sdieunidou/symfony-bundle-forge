# __BUNDLE_TITLE__

[![CI](https://github.com/__VENDOR_LOWER__/__NAME_KEBAB__-bundle/actions/workflows/ci.yml/badge.svg)](https://github.com/__VENDOR_LOWER__/__NAME_KEBAB__-bundle/actions/workflows/ci.yml)
[![Static analysis](https://github.com/__VENDOR_LOWER__/__NAME_KEBAB__-bundle/actions/workflows/static-analysis.yml/badge.svg)](https://github.com/__VENDOR_LOWER__/__NAME_KEBAB__-bundle/actions/workflows/static-analysis.yml)
[![Latest Stable Version](https://poser.pugx.org/__PACKAGE__/v)](https://packagist.org/packages/__PACKAGE__)
[![License](https://poser.pugx.org/__PACKAGE__/license)](https://packagist.org/packages/__PACKAGE__)

__DESCRIPTION__

It exposes a small, pluggable greeting service that you can extend with your own
greeting styles through a single PHP 8 attribute — and it is wired the modern
Symfony way (`AbstractBundle`, PHP service config, autoconfiguration).

## Compatibility

| Version | PHP    | Symfony            |
|---------|--------|--------------------|
| `1.x`   | `>=8.2`| `6.4` / `7.4` / `8.x` |

## Installation

```bash
composer require __PACKAGE__
```

If you use [Symfony Flex](https://symfony.com/doc/current/setup/flex.html) the
bundle is registered automatically. Otherwise enable it in
`config/bundles.php`:

```php
return [
    // ...
    __NS__\__BUNDLE_CLASS__::class => ['all' => true],
];
```

## Quick start

Autowire the public contract and render a greeting:

```php
use __NS__\Contracts\GreetingManagerInterface;

final class WelcomeController
{
    public function __construct(private readonly GreetingManagerInterface $greetings)
    {
    }

    public function __invoke(): Response
    {
        return new Response($this->greetings->greet('Ada'));        // "Good day, Ada."
        // $this->greetings->greet('Ada', 'casual');                // "Hey Ada!"
    }
}
```

Add your own style by implementing `GreeterInterface` and tagging it with
`#[AsGreeter]` — no service configuration required:

```php
use __NS__\Attribute\AsGreeter;
use __NS__\Contracts\GreeterInterface;

#[AsGreeter(style: 'pirate', priority: 10)]
final class PirateGreeter implements GreeterInterface
{
    public function getStyle(): string
    {
        return 'pirate';
    }

    public function greet(string $name): string
    {
        return "Ahoy, {$name}!";
    }
}
```

Inspect your configuration and registered styles at any time:

```bash
php bin/console __ALIAS__:diagnose
```

## Documentation

Full documentation lives in [`docs/`](docs/index.rst): installation,
configuration reference, extending the bundle, the console command and testing.

## Contributing

Please read [CONTRIBUTING.md](CONTRIBUTING.md). It covers the local setup, the
`composer` scripts and the backward-compatibility promise.

## Security

Please read our [security policy](SECURITY.md) to report vulnerabilities.

## License

Released under the [MIT License](LICENSE).
