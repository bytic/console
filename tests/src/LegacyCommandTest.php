<?php

declare(strict_types=1);

namespace ByTIC\Console\Tests;

use ByTIC\Console\Tests\Fixtures\Commands\LegacyCommand;
use Nip\Container\Container;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use Symfony\Component\Console\Tester\CommandTester;

class LegacyCommandTest extends AbstractTest
{
    #[IgnoreDeprecations]
    public function testCommandWrittenForVersionOneStillRuns(): void
    {
        $container = Container::getInstance();
        $container->set('legacy.value', 'from the global container');

        $this->expectUserDeprecationMessageMatches('/Reading the global container/');
        $tester = new CommandTester(new LegacyCommand());
        self::assertSame(0, $tester->execute([]));
        foreach (['Title', '12', 'cell', 'from the global container'] as $text) {
            self::assertStringContainsString($text, $tester->getDisplay());
        }
    }
}
