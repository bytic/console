<?php

declare(strict_types=1);

namespace ByTIC\Console\Tests\Support;

use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use ByTIC\Console\Support\SetRequestForConsole;
use ByTIC\Console\Tests\AbstractTest;
use Nip\Config\Config;
use Nip\Container\Container;

class SetRequestForConsoleTest extends AbstractTest
{
    public function testRequestUsesSuppliedContainerRatherThanGlobalConfig(): void
    {
        $container = new Container();
        $container->set('config', new Config(['app' => ['url' => 'https://console.example/base']]));
        SetRequestForConsole::bootstrap($container);
        self::assertSame('console.example', $container->get('request')->getHost());
        self::assertSame('/base', $container->get('request')->getBaseUrl());
    }

    public function testMissingConfigUsesLocalhost(): void
    {
        $container = new Container();
        SetRequestForConsole::bootstrap($container);
        self::assertSame('localhost', $container->get('request')->getHost());
    }

    #[IgnoreDeprecations]
    public function testUrlWithoutSchemeIsStillAccepted(): void
    {
        $container = new Container();
        $container->set('config', new Config(['app' => ['url' => 'console.example']]));
        $this->expectUserDeprecationMessageMatches('/"console.example" is not a full URL/');
        SetRequestForConsole::bootstrap($container);
        self::assertTrue($container->has('request'));
    }
}
