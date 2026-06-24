# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.0] - __DATE__

### Added

- Initial release.
- `GreetingManagerInterface` public service to render greetings.
- Pluggable greeting styles via `GreeterInterface` and the `#[AsGreeter]` attribute.
- Built-in `formal` and `casual` greeters.
- `__ALIAS__:diagnose` console command.
- Zero-configuration boot with `default_style`, `format`, `case` and `trim` options.

[Unreleased]: https://github.com/__VENDOR_LOWER__/__NAME_KEBAB__-bundle/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/__VENDOR_LOWER__/__NAME_KEBAB__-bundle/releases/tag/v1.0.0
