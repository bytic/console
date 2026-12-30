<?php

declare(strict_types=1);

namespace ByTIC\Console;

use ByTIC\Console\CommandLoader\CommandLoader;
use ByTIC\Console\Support\CommandFactory;
use Nip\Container\Container;
use Nip\Container\ServiceProviders\Providers\AbstractSignatureServiceProvider;

class ConsoleServiceProvider extends AbstractSignatureServiceProvider
{
    public function register()
    {
        $this->registerCommandLoader();
        $this->registerApplication();
    }

    public function registerApplication()
    {
        $container = $this->consoleContainer();
        if (!CommandFactory::isRegistered(Application::class, $container)) {
            $container->share(Application::class, static function () use ($container): Application {
                static $application;
                if ($application === null) {
                    $application = new Application();
                    $application->setContainer($container);
                    $application->setCommandLoader($container->get(CommandLoader::class));
                }

                return $application;
            });
        } else {
            $application = $container->get(Application::class);
            if (!$application instanceof Application) {
                throw new \LogicException('The console application service must be a ByTIC console application.');
            }
            $application->setContainer($container);
            $application->setCommandLoader($container->get(CommandLoader::class));
        }
        $container->alias(Application::class, 'console.application');
    }

    public function registerCommandLoader()
    {
        $container = $this->consoleContainer();
        if (!CommandFactory::isRegistered(CommandLoader::class, $container)) {
            $container->share(CommandLoader::class, static function () use ($container): CommandLoader {
                static $loader;
                if ($loader === null) {
                    $loader = new CommandLoader();
                    $loader->setContainer($container);
                }

                return $loader;
            });
        } else {
            $loader = $container->get(CommandLoader::class);
            if (!$loader instanceof CommandLoader) {
                throw new \LogicException('The console command loader service must be a ByTIC command loader.');
            }
            $loader->setContainer($container);
        }
        $container->alias(CommandLoader::class, 'console.command-loader');
    }

    public function provides()
    {
        return [Application::class, CommandLoader::class, 'console.application', 'console.command-loader'];
    }

    private function consoleContainer(): Container
    {
        $container = $this->getContainer();
        if (!$container instanceof Container) {
            throw new \LogicException('ConsoleServiceProvider requires a ByTIC container.');
        }

        return $container;
    }
}
