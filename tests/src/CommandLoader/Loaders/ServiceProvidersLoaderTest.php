<?php

declare(strict_types=1);

namespace ByTIC\Console\Tests\CommandLoader\Loaders;

use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use ByTIC\Console\CommandLoader\Loaders\ServiceProvidersLoader;
use ByTIC\Console\Tests\AbstractTest;
use ByTIC\Console\Tests\Fixtures\ServiceProviders\GenericServiceProvider;
use Nip\Application\Application;
use Nip\Container\Container;

/**
 * Class ServiceProvidersLoaderTest
 */
class ServiceProvidersLoaderTest extends AbstractTest
{
    public function test_getProviders_empty_container()
    {
        $container = new Container();
        $loader = new ServiceProvidersLoader();
        $loader->setContainer($container);

        $providers = $loader->getProviders();
        self::assertIsArray($providers);
        self::assertCount(0, $providers);
    }

    public function test_generate_commands()
    {
        $loader = new ServiceProvidersLoader();
        $loader->useProviders([new GenericServiceProvider()]);

        $commands = $loader->getCommands();
        self::assertCount(1, $commands);
    }

    public function testProvidersAreInstanceScoped(): void
    {
        $first = new ServiceProvidersLoader();
        $first->useProviders([new GenericServiceProvider()]);
        $second = new ServiceProvidersLoader();
        $second->setContainer(new Container());
        self::assertCount(1, $first->getCommands());
        self::assertSame([], $second->getCommands());
        $first->useProviders([]);
        self::assertSame([], $first->getCommands());
    }

    #[IgnoreDeprecations]
    public function testStaticProvidersStillReachEveryLoader(): void
    {
        $loader = new ServiceProvidersLoader();
        $loader->setContainer(new Container());
        try {
            ServiceProvidersLoader::setProviders([new GenericServiceProvider()]);
            self::assertCount(1, $loader->getCommands());
        } finally {
            ServiceProvidersLoader::setProviders(null);
        }
        $loader->reset();
        self::assertSame([], $loader->getCommands());
    }

    public function testProvidersOfTheApplicationAreFound(): void
    {
        $container = new Container();
        $application = new Application();
        $application->setContainer($container);
        $application->getProviderRepository()->add(new GenericServiceProvider());
        $container->set('app', $application);
        $loader = new ServiceProvidersLoader();
        $loader->setContainer($container);
        self::assertCount(1, $loader->getCommands());
    }
}
