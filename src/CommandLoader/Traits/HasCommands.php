<?php

declare(strict_types=1);

namespace ByTIC\Console\CommandLoader\Traits;

use ByTIC\Console\Command;
use ByTIC\Console\Support\CommandFactory;
use Closure;
use Symfony\Component\Console\Command\Command as SymfonyCommand;
use Symfony\Component\Console\Command\LazyCommand;
use Symfony\Component\Console\Exception\LogicException;

trait HasCommands
{
    /** @var array<string, SymfonyCommand> */
    protected $commands = [];

    /**
     * @return void
     */
    public function addCommand(SymfonyCommand $command)
    {
        $name = (string) $command->getName();
        if ($name === '') {
            trigger_deprecation('bytic/console', '2.0', 'Registering the command "%s" without a name is deprecated, it is ignored.', $command::class);

            return;
        }

        $current = $this->commands[$name] ?? null;
        if ($current !== null && $current !== $command && !$this->isSameCommand($current, $command)) {
            trigger_deprecation('bytic/console', '2.0', 'Registering the command name "%s" twice is deprecated, "%s" replaces "%s".', $name, $command::class, $current::class);
        }
        $this->commands[$name] = $command;

        foreach ($command->getAliases() as $alias) {
            $current = $this->commands[$alias] ?? null;
            if ($current === null || $current->getName() === $name) {
                $this->commands[$alias] = $command;
            } elseif ($current !== $command) {
                trigger_deprecation('bytic/console', '2.0', 'The alias "%s" of the command "%s" is ignored because "%s" already uses it.', $alias, $name, $current->getName());
            }
        }
    }

    /** @return array<string, SymfonyCommand> */
    public function getCommands(): array
    {
        if (!$this->isLoading) {
            $this->checkLoaded();
        }

        return $this->commands;
    }

    /** @param array<array-key, SymfonyCommand> $commands */
    public function setCommands(array $commands): void
    {
        $this->commands = [];
        foreach ($commands as $key => $command) {
            $this->addCommand($command);
            if (is_string($key) && !isset($this->commands[$key])) {
                trigger_deprecation('bytic/console', '2.0', 'Registering the command "%s" as "%s" through the array key is deprecated, use an alias.', $command->getName(), $key);
                $this->commands[$key] = $command;
            }
        }
    }

    /**
     * @param array<array-key, SymfonyCommand|class-string<SymfonyCommand>|Closure>|mixed $commands
     * @return $this
     */
    public function resolveCommands($commands)
    {
        if (!is_array($commands)) {
            trigger_deprecation('bytic/console', '2.0', 'Passing commands to "%s()" as separate arguments is deprecated, pass an array.', __METHOD__);
            $commands = func_get_args();
        }
        foreach ($commands as $command) {
            $this->addCommand($this->resolve($command));
        }

        return $this;
    }

    /**
     * @param SymfonyCommand|class-string<SymfonyCommand>|Closure $command
     * @return SymfonyCommand
     */
    public function resolve($command)
    {
        $container = $this->hasContainer() ? $this->getContainer() : null;
        if ($command instanceof Closure) {
            $command = $command();
        } elseif (is_string($command)) {
            $command = CommandFactory::create($command, $container);
        }

        if (!$command instanceof SymfonyCommand) {
            throw new LogicException('Command registrations must resolve to a Symfony command.');
        }
        if ($command instanceof Command && $container !== null) {
            $command->setContainer($container);
        }

        return $command;
    }

    /**
     * The same class found twice, for example by a provider and in the Console folder.
     */
    private function isSameCommand(SymfonyCommand $first, SymfonyCommand $second): bool
    {
        $class = static fn(SymfonyCommand $command): string => $command instanceof LazyCommand
            ? $command->getCommand()::class
            : $command::class;

        return $class($first) !== SymfonyCommand::class && $class($first) === $class($second);
    }
}
