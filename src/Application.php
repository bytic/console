<?php

declare(strict_types=1);

namespace ByTIC\Console;

use ByTIC\Console\Application\DetectBinary;
use ByTIC\Console\Application\HasBootstrappers;
use Nip\Container\ContainerAwareTrait;
use Symfony\Component\Console\Application as SymfonyApplication;
use Composer\InstalledVersions;

/**
 * Class Application
 */
class Application extends SymfonyApplication
{
    use ContainerAwareTrait;
    use HasBootstrappers;
    use DetectBinary;

    /**
     * @inheritDoc
     */
    public function __construct($name = 'BYTIC Console', $version = null)
    {
        $version ??= InstalledVersions::isInstalled('bytic/console')
            ? InstalledVersions::getPrettyVersion('bytic/console')
            : '2.0-dev';
        parent::__construct((string) $name, (string) ($version ?? '2.0-dev'));
        $this->bootstrap();
    }

    /**
     * Format the given command as a fully-qualified executable command.
     *
     * @param  string  $string
     * @return string
     */
    public static function formatCommandString($string)
    {
        return sprintf('%s %s', static::byticBinary(), $string);
    }

    /**
     * Symfony's Kernel, for the commands of Symfony bundles that ask for it.
     */
    public function getKernel(): object
    {
        if (!$this->hasContainer() || !$this->getContainer()->has('kernel')) {
            throw new \LogicException('This command needs the Symfony kernel, which exists only in applications that load Symfony bundles.');
        }

        return $this->getContainer()->get('kernel');
    }
}
