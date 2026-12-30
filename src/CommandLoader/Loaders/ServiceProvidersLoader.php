<?php

declare(strict_types=1);

namespace ByTIC\Console\CommandLoader\Loaders;

use Nip\Application\Application;
use Nip\Container\ServiceProviders\ProviderRepository;
use Psr\Container\ContainerInterface;

class ServiceProvidersLoader extends AbstractLoader
{
    /**
     * Providers set for all loaders, through the deprecated static methods.
     *
     * @var iterable<object>|ProviderRepository|null
     */
    protected static $providers = null;

    /** @var list<object>|null */
    private ?array $ownProviders = null;

    /** @return list<object> */
    public function getProviders(): array
    {
        if ($this->ownProviders !== null) {
            return $this->ownProviders;
        }
        if (self::$providers !== null) {
            return $this->toList(self::$providers);
        }

        return $this->fromContainer($this->getContainer());
    }

    /**
     * Sets the providers of this loader only.
     *
     * @param iterable<object>|ProviderRepository $providers
     */
    public function useProviders(iterable|ProviderRepository $providers): void
    {
        $this->ownProviders = $this->toList($providers);
        $this->reset();
    }

    public function setProvidersFromContainer(ContainerInterface $container): void
    {
        $this->useProviders($this->fromContainer($container));
    }

    /**
     * @deprecated since 2.0, use useProviders() or let the loader read the container's providers
     */
    public static function setProvidersFromApplication(Application $application): void
    {
        trigger_deprecation('bytic/console', '2.0', '"%s()" is deprecated, use "useProviders()" on the loader.', __METHOD__);
        self::$providers = $application->getProviderRepository();
    }

    /**
     * @deprecated since 2.0, use useProviders()
     * @param iterable<object>|ProviderRepository|null $providers
     */
    public static function setProviders($providers): void
    {
        trigger_deprecation('bytic/console', '2.0', '"%s()" is deprecated because it changes all loaders, use "useProviders()" on the loader.', __METHOD__);
        self::$providers = $providers;
    }

    protected function generateCommands(): array
    {
        $commands = [];
        foreach ($this->getProviders() as $provider) {
            $commands = array_merge($commands, $this->loadCommandsFromProvider($provider));
        }

        return $commands;
    }

    /**
     * @param object $provider
     * @return array
     */
    protected function loadCommandsFromProvider($provider)
    {
        return method_exists($provider, 'getCommands') ? $provider->getCommands() : [];
    }

    /**
     * The providers of the application come first, because the container does not
     * return the repository that an application gave it.
     *
     * @return list<object>
     */
    private function fromContainer(?ContainerInterface $container): array
    {
        if ($container === null) {
            return [];
        }
        $sources = $container->has('app') ? [$container->get('app'), $container] : [$container];
        foreach ($sources as $source) {
            $repository = method_exists($source, 'getProviderRepository') ? $source->getProviderRepository() : null;
            $providers = $repository instanceof ProviderRepository ? $this->toList($repository) : [];
            if ($providers !== []) {
                return $providers;
            }
        }

        return [];
    }

    /**
     * @param iterable<object>|ProviderRepository $providers
     * @return list<object>
     */
    private function toList(iterable|ProviderRepository $providers): array
    {
        if ($providers instanceof ProviderRepository) {
            $providers = $providers->getProviders();
        }

        return is_array($providers) ? array_values($providers) : iterator_to_array($providers, false);
    }
}
