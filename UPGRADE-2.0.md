# Upgrading to 2.0

2.0 keeps the 1.x API. Commands, loaders and applications written for 1.x keep
working, and what will change in 3.0 triggers a deprecation (through
`symfony/deprecation-contracts`, so your error handler or PHPUnit can show it).

## Platform

PHP 8.2 is required, and Symfony 5 is no longer supported. Console, Process and
Finder accept `^6.0 || ^7.0 || ^8.0`. Console 8.1 and later need
`bytic/container` 2.0.9 or later.

`bytic/config`, `bytic/http` and `bytic/utility` are now declared as requirements;
1.x used them without declaring them.

## Deprecated, still working

| 1.x behaviour | Use instead |
| --- | --- |
| `handle()` returning something other than an integer or null | Return `self::SUCCESS`, `self::FAILURE` or `self::INVALID` |
| A command reading the global container | Add the command to a ByTIC console application, or call `setContainer()` |
| `ServiceProvidersLoader::setProviders()` and `setProvidersFromApplication()`, which change every loader | `useProviders()` on the loader, or let it read the container's providers |
| Two different commands with the same name: the last one wins | Give each command its own name |
| Commands without a name: they are ignored | Name the command |
| `setCommands()` with a key that is not the command's name | An alias |
| `resolveCommands($a, $b)` | `resolveCommands([$a, $b])` |
| Command folders that do not exist, and files that do not autoload: they are ignored | Correct the folder, or use `setNamespaces()` |
| `setupRequest()`, `setup()`, `preHandleRequest()` and `preRouting()` called on the application when the console starts | A bootstrapper or a service provider |
| `app.url` without a scheme and host | A full URL |

## New

- `phpBinaryPath()` and `byticBinaryPath()` return paths that are not escaped, for
  Symfony Process argument arrays. `phpBinary()`, `byticBinary()` and
  `formatCommandString()` return the same strings as in 1.x.
- Constructor injection: a command that needs constructor arguments is created by
  the container.
- Commands of Symfony bundles appear in the ByTIC console, next to your own. When a
  name is used twice, the ByTIC command is kept.
- Aliases work through the command loader.
- Plain Symfony commands in the application's `Console` folder are found too.
- `setNamespaces()`, `setLoaders()` and `reset()` on the loaders, and
  `Application::clearBootstrappers()` for tests.

## Small differences to know about

- `$output` and `$io` in a command are now the same object.
- A nested `call()` is not interactive when its parent is not.
- A command with `#[AsCommand]` and no `configure()` method is created only when it
  runs, so `Application::find()` returns Symfony's `LazyCommand` for it.
- An error while the console starts is written to stderr, and the exit status is 1.
  In 1.x some of these errors were hidden.
- The default version shown by the console is the installed package version.
