# Changelog

## 2.0.0 - Unreleased

### Added

- Explicit production dependency constraints and PHP 8.2 baseline.
- An inactive CI template with Symfony Console, Finder, and Process 6/7/8 compatibility jobs, including
  compatible mixed 7/8 installations.
- Shared console services, container-backed command construction, attribute-based
  lazy discovery, aliases, namespace mappings, and discovery reset support.
- Regression coverage for handlers, nested calls, interactive helpers, discovery,
  container isolation, request context, and installed production consumers.
- PHPUnit 11.5, PHPStan 2, PER-CS 2.0 formatting, and Composer scripts.

- Commands of Symfony bundles, when the application loads bundles.
- `phpBinaryPath()` and `byticBinaryPath()`, `ServiceProvidersLoader::useProviders()`.

### Changed

- Symfony 5 and PHP versions below 8.2 are no longer supported.
- The rest of the 1.x API keeps working. What will change in 3.0 triggers a
  deprecation.
- Startup uses Composer's binary proxy, validates the application and binds its
  container and path.
- Command output uses one style instance; table rows support iterables.
- Startup errors are written to stderr with exit status 1.

See [UPGRADE-2.0.md](UPGRADE-2.0.md) for the deprecations and what to use instead.
