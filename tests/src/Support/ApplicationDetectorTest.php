<?php

declare(strict_types=1);

namespace ByTIC\Console\Tests\Support;

use Nip\Container\ServiceProviders\ProviderRepository;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use ByTIC\Console\Support\ApplicationDetector;
use ByTIC\Console\Tests\AbstractTest;
use Nip\Container\Container;

/**
 * Class ApplicationDetectorTest
 */
class ApplicationDetectorTest extends AbstractTest
{
    public function test_getContainer()
    {
        $probe = static function (\Throwable $exception): void {};
        $previous = set_exception_handler($probe);
        restore_exception_handler();
        try {
            $applicationDetector = new ApplicationDetector(TEST_FIXTURE_PATH . '/demoapp');
            $container = $applicationDetector->getContainer();
            self::assertInstanceOf(Container::class, $container);
            self::assertSame($container, $applicationDetector->getContainer());
            self::assertSame(TEST_FIXTURE_PATH . '/demoapp/application', (string) $container->get('path'));
        } finally {
            // ByTIC's bootstrap can install a process-wide exception handler.
            $installed = set_exception_handler($probe);
            restore_exception_handler();
            if ($installed !== $previous) {
                restore_exception_handler();
            }
        }
    }

    public function testInvalidBaseDirectoryFails(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ApplicationDetector(TEST_FIXTURE_PATH . '/missing');
    }

    public function testMissingApplicationIsOptional(): void
    {
        self::assertFalse((new ApplicationDetector(PROJECT_BASE_PATH))->getContainer());
    }

    #[IgnoreDeprecations]
    public function testLegacyHooksAreStillCalled(): void
    {
        $application = new class {
            public array $calls = [];
            private Container $container;

            public function __construct()
            {
                $this->container = new Container();
            }

            public function hasContainer(): bool
            {
                return true;
            }

            public function getContainer(): Container
            {
                return $this->container;
            }

            public function path(): string
            {
                return __DIR__;
            }

            public function getProviderRepository(): ProviderRepository
            {
                return new ProviderRepository();
            }

            public function bootstrap(): void
            {
                $this->calls[] = 'bootstrap';
            }

            public function setupRequest(): void
            {
                $this->calls[] = 'setupRequest';
            }

            public function preRouting(): void
            {
                $this->calls[] = 'preRouting';
            }
        };
        $detector = new class (__DIR__) extends ApplicationDetector {
            public object $application;

            protected function getBootstrapApp()
            {
                return $this->application;
            }
        };
        $detector->application = $application;
        $global = Container::getInstance();
        try {
            self::assertSame($application->getContainer(), $detector->getContainer());
        } finally {
            Container::setInstance($global);
        }
        self::assertSame(['bootstrap', 'setupRequest', 'preRouting'], $application->calls);
    }
}
