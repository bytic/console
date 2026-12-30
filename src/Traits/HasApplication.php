<?php

declare(strict_types=1);

namespace ByTIC\Console\Traits;

use Nip\Application\Application;
use Nip\Container\Container;
use Psr\Container\ContainerInterface;

/**
 * Trait HasApplication
 */
trait HasApplication
{
    /** @var ContainerInterface|null */
    protected $container = null;

    /**
     * @return $this
     */
    public function setContainer(ContainerInterface $container)
    {
        $this->container = $container;

        return $this;
    }

    /**
     * @return Container|ContainerInterface
     */
    public function getContainer()
    {
        $container = $this->findContainer();
        if ($container !== null) {
            return $container;
        }

        $container = Container::getInstance();
        trigger_deprecation('bytic/console', '2.0', 'Reading the global container from the command "%s" is deprecated, call setContainer() or add the command to a ByTIC console application.', static::class);

        return $container;
    }

    /**
     * The container of this command or of its console application.
     */
    private function findContainer(): ?ContainerInterface
    {
        if ($this->container !== null) {
            return $this->container;
        }
        $application = $this->getApplication();

        return $application instanceof \ByTIC\Console\Application && $application->hasContainer()
            ? $application->getContainer()
            : null;
    }

    /**
     * @param null|string $name
     * @return mixed|Container|object
     */
    protected function getFromContainer($name = null)
    {
        if (empty($name)) {
            return $this->getContainer();
        }

        return $this->getContainer()->get($name);
    }

    /**
     * @return Application|Container
     */
    protected function getByticApp()
    {
        return $this->getFromContainer('app');
    }
}
