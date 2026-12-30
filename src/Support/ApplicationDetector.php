<?php

declare(strict_types=1);

namespace ByTIC\Console\Support;

use Nip\Application\Application;
use Nip\Container\Container;

class ApplicationDetector
{
    /**
     * Methods that 1.x called on an application after bootstrap(), when it has them.
     */
    private const LEGACY_HOOKS = ['setupRequest', 'setup', 'preHandleRequest', 'preRouting'];

    protected $basePath;
    private ?Container $container = null;

    public function __construct(?string $basePath = null)
    {
        $basePath ??= defined('BYTIC_CONSOLE_ROOT_DIR') ? BYTIC_CONSOLE_ROOT_DIR : null;
        if ($basePath === null || !is_dir($basePath)) {
            throw new \InvalidArgumentException(sprintf('Invalid console base directory "%s".', $basePath ?? ''));
        }
        $this->basePath = $basePath;
    }

    /**
     * @return Container|false False when there is no application
     */
    public function getContainer()
    {
        if ($this->container !== null) {
            return $this->container;
        }
        $app = $this->getBootstrapApp();
        if ($app === false) {
            return false;
        }
        $this->initBootstrapApp($app);
        $container = $app->getContainer();
        if (!$container instanceof Container) {
            throw new \UnexpectedValueException('The ByTIC application must provide a ByTIC container.');
        }

        return $this->container = $container;
    }

    /**
     * @param Application $app
     * @return void
     */
    protected function initBootstrapApp($app)
    {
        if (!$app->hasContainer()) {
            $app->initContainer();
        }
        $container = $app->getContainer();
        if (!$container instanceof Container) {
            throw new \UnexpectedValueException('The ByTIC application must provide a ByTIC container.');
        }
        Container::setInstance($container);
        $container->set('app', $app);
        if (!$container->has('path')) {
            $container->setParameter('path', $app->path());
        }

        $app->bootstrap();
        // bootstrap() can replace the container, for example when it loads Symfony bundles.
        $container = $app->getContainer();
        if ($container instanceof Container) {
            $container->setProviderRepository($app->getProviderRepository());
        }

        foreach (self::LEGACY_HOOKS as $hook) {
            if (method_exists($app, $hook)) {
                trigger_deprecation('bytic/console', '2.0', 'Calling "%s::%s()" when the console starts is deprecated, move what the console needs to a bootstrapper or a service provider.', $app::class, $hook);
                $app->{$hook}();
            }
        }
    }

    /**
     * @return Application|false
     */
    protected function getBootstrapApp()
    {
        $file = $this->initAppFile();
        if ($file === false) {
            return false;
        }
        $app = require $file;
        if (!$app instanceof Application) {
            throw new \UnexpectedValueException(sprintf('Bootstrap "%s" must return a ByTIC application.', $file));
        }

        return $app;
    }

    /**
     * @return string|false
     */
    protected function initAppFile()
    {
        $base = realpath($this->basePath);
        if ($base === dirname(__DIR__, 2)) {
            return false;
        }
        $file = $base . DIRECTORY_SEPARATOR . 'bootstrap' . DIRECTORY_SEPARATOR . 'app.php';

        return is_file($file) ? $file : false;
    }
}
