<?php

declare(strict_types=1);

namespace ByTIC\Console\Support;

use Psr\Container\ContainerInterface;

/**
 * Creates commands from their class name.
 *
 * @internal
 */
final class CommandFactory
{
    /**
     * Uses the service registered for the class, if there is one. Otherwise a class
     * that needs no arguments is created directly, as in 1.x, and any other class is
     * autowired by the container.
     */
    public static function create(string $class, ?ContainerInterface $container): object
    {
        if ($container !== null && self::isRegistered($class, $container)) {
            return $container->get($class);
        }
        $constructor = (new \ReflectionClass($class))->getConstructor();
        if ($container === null || $constructor === null || $constructor->getNumberOfRequiredParameters() === 0) {
            return new $class();
        }

        return $container->get($class);
    }

    /**
     * Whether the container has a service for the class. The ByTIC container's own has()
     * is true for every class that exists, because it can autowire them.
     */
    public static function isRegistered(string $class, ContainerInterface $container): bool
    {
        if (method_exists($container, 'getSymfonyContainer')) {
            return $container->getSymfonyContainer()->has($class);
        }

        return $container->has($class);
    }
}
