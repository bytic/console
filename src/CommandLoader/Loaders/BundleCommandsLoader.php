<?php

declare(strict_types=1);

namespace ByTIC\Console\CommandLoader\Loaders;

use Symfony\Component\Console\CommandLoader\CommandLoaderInterface;

/**
 * Finds the commands of Symfony bundles, and services tagged "console.command",
 * when the application loads bundles.
 */
class BundleCommandsLoader extends AbstractLoader
{
    private const SERVICE = 'console.command_loader';

    protected function generateCommands(): array
    {
        $container = $this->getContainer();
        $loader = $container->has(self::SERVICE) ? $container->get(self::SERVICE) : null;
        if (!$loader instanceof CommandLoaderInterface) {
            return [];
        }

        $commands = [];
        foreach ($loader->getNames() as $name) {
            $command = $loader->get($name);
            // The names include aliases, which the command itself knows.
            if ($command->getName() === $name) {
                $commands[] = $command;
            }
        }

        return $commands;
    }
}
