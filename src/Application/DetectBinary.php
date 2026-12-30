<?php

declare(strict_types=1);

namespace ByTIC\Console\Application;

use ByTIC\Console\Support\ProcessUtils;
use Symfony\Component\Process\PhpExecutableFinder;

/**
 * Trait DetectBinary
 */
trait DetectBinary
{
    /**
     * The PHP executable, escaped for use in a shell command.
     * Use phpBinaryPath() with Symfony Process argument arrays.
     *
     * @return string
     */
    public static function phpBinary()
    {
        return ProcessUtils::escapeArgument(static::phpBinaryPath());
    }

    /**
     * The path of the PHP executable, not escaped.
     */
    public static function phpBinaryPath(): string
    {
        $binary = (new PhpExecutableFinder())->find(false);
        if ($binary === false) {
            throw new \RuntimeException('Unable to locate a PHP executable.');
        }

        return $binary;
    }

    /**
     * The bytic executable, for use in a shell command. As in 1.x, only a path
     * set through the BYTIC_BINARY constant is escaped.
     * Use byticBinaryPath() with Symfony Process argument arrays.
     *
     * @return string
     */
    public static function byticBinary()
    {
        static $path;
        if (empty($path)) {
            $path = static::byticBinaryFinder();
        }

        return $path;
    }

    /**
     * The path of the bytic executable, not escaped.
     */
    public static function byticBinaryPath(): string
    {
        if (defined('BYTIC_BINARY')) {
            return BYTIC_BINARY;
        }
        if (!defined('BYTIC_CONSOLE_ROOT_DIR')) {
            require dirname(__DIR__, 2) . '/bootstrap/constants.php';
        }
        if (defined('BYTIC_CONSOLE_ROOT_DIR')) {
            $proxy = BYTIC_CONSOLE_ROOT_DIR . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'bytic';
            if (is_file($proxy)) {
                return $proxy;
            }
        }

        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'bytic';
    }

    /**
     * @return string
     */
    protected static function byticBinaryFinder()
    {
        $path = static::byticBinaryPath();

        return defined('BYTIC_BINARY') ? ProcessUtils::escapeArgument($path) : $path;
    }
}
