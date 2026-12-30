<?php

declare(strict_types=1);

namespace ByTIC\Console\CommandLoader\Loaders;

use Nip\Container\ContainerAwareTrait;
use Psr\Container\ContainerInterface;

/**
 * Class AbstractLoader
 */
abstract class AbstractLoader
{
    use ContainerAwareTrait {
        setContainer as private assignContainer;
    }

    protected $commands = null;

    /**
     * @return $this
     */
    public function setContainer(ContainerInterface $container)
    {
        if ($this->container !== $container) {
            $this->assignContainer($container);
            $this->reset();
        }

        return $this;
    }

    /**
     * @return array
     */
    public function getCommands()
    {
        if ($this->commands === null) {
            $this->commands = $this->generateCommands();
        }
        return $this->commands;
    }

    /**
     * @return array
     */
    abstract protected function generateCommands(): array;

    public function reset(): void
    {
        $this->commands = null;
    }
}
