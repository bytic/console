<?php

declare(strict_types=1);

namespace ByTIC\Console\Tests\CommandLoader;

use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use ByTIC\Console\CommandLoader\CommandLoader;
use ByTIC\Console\CommandLoader\Loaders\AbstractLoader;
use ByTIC\Console\CommandLoader\Loaders\BundleCommandsLoader;
use ByTIC\Console\Tests\AbstractTest;
use ByTIC\Console\Tests\Fixtures\Commands\ConfiguredCommand;
use ByTIC\Console\Tests\Fixtures\Commands\Dependency;
use ByTIC\Console\Tests\Fixtures\Commands\DependencyCommand;
use ByTIC\Console\Tests\Fixtures\Commands\DisabledCommand;
use Nip\Container\Container;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\CommandLoader\FactoryCommandLoader;
use Symfony\Component\Console\Exception\CommandNotFoundException;
use Symfony\Component\Console\Exception\LogicException;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Console\Tester\ApplicationTester;
use ByTIC\Console\Application;

class CommandLoaderTest extends AbstractTest
{
    public function testMetadataDiscoveryIsLazyAndInstancesAreReused(): void
    {
        DependencyCommand::$constructions = 0;
        $container = new Container();
        $container->set(Dependency::class, new Dependency('from container'));
        $loader = new CommandLoader();
        $loader->setContainer($container);
        $discovery = $this->discovery([DependencyCommand::class]);
        $loader->setLoaders([$discovery]);

        self::assertSame(['test:dependency', 'test:alias'], $loader->getNames());
        self::assertTrue($loader->has('test:dependency'));
        self::assertSame(0, DependencyCommand::$constructions);
        self::assertSame(1, $discovery->calls);
        $application = new Application();
        $application->setAutoExit(false);
        $application->setCommandLoader($loader);
        self::assertSame(0, (new ApplicationTester($application))->run(['command' => 'list']));
        self::assertSame(0, DependencyCommand::$constructions);
        self::assertSame($loader->get('test:dependency'), $loader->get('test:alias'));
        $tester = new CommandTester($loader->get('test:alias'));
        self::assertSame(Command::FAILURE, $tester->execute([]));
        self::assertStringContainsString('from container', $tester->getDisplay());
        $tester->execute([]);
        self::assertSame(1, DependencyCommand::$constructions);
    }

    #[IgnoreDeprecations]
    public function testLastDuplicateNameWinsWithADeprecation(): void
    {
        $first = new Command('same');
        $last = new Command('same');
        $loader = new CommandLoader();
        $loader->setContainer(new Container());
        $loader->setLoaders([$this->discovery([$first, $last])]);

        $this->expectUserDeprecationMessageMatches('/Registering the command name "same" twice is deprecated/');
        self::assertSame($last, $loader->get('same'));
    }

    public function testTheSameClassCanBeDiscoveredTwice(): void
    {
        $loader = new CommandLoader();
        $loader->setContainer(new Container());
        $loader->setLoaders([$this->discovery([DependencyCommand::class, DependencyCommand::class])]);
        self::assertSame(['test:dependency', 'test:alias'], $loader->getNames());
    }

    #[IgnoreDeprecations]
    public function testAnAliasNeverReplacesACommandName(): void
    {
        $named = new Command('one');
        $aliased = (new Command('two'))->setAliases(['one']);
        foreach ([[$named, $aliased], [$aliased, $named]] as $commands) {
            $loader = new CommandLoader();
            $loader->setContainer(new Container());
            $loader->setLoaders([$this->discovery($commands)]);
            self::assertSame($named, $loader->get('one'));
        }
    }

    #[IgnoreDeprecations]
    public function testUnnamedCommandsAreIgnored(): void
    {
        $loader = new CommandLoader();
        $loader->setContainer(new Container());
        $loader->setLoaders([$this->discovery([new Command()])]);
        $this->expectUserDeprecationMessageMatches('/without a name is deprecated/');
        self::assertSame([], $loader->getNames());
    }

    public function testCommandsWithAConfigureMethodAreNotLazy(): void
    {
        $loader = new CommandLoader();
        $loader->setContainer(new Container());
        $loader->setLoaders([$this->discovery([ConfiguredCommand::class])]);
        self::assertInstanceOf(ConfiguredCommand::class, $loader->get('test:configured'));
        self::assertSame('From configure()', $loader->get('test:configured')->getDescription());
    }

    #[IgnoreDeprecations]
    public function testLegacyRegistration(): void
    {
        $loader = new CommandLoader();
        $loader->setLoaders([]);
        self::assertInstanceOf(DisabledCommand::class, $loader->resolve(DisabledCommand::class));
        $loader->resolveCommands(new Command('one'), new Command('two'));
        self::assertSame(['one', 'two'], $loader->getNames());
        $loader->setCommands(['key' => $command = new Command('three')]);
        self::assertSame($command, $loader->get('key'));
        self::assertSame($command, $loader->get('three'));
    }

    public function testMissingCommandsHaveSymfonyException(): void
    {
        $loader = new CommandLoader();
        $loader->setContainer(new Container());
        $loader->setLoaders([]);
        $this->expectException(CommandNotFoundException::class);
        $loader->get('missing');
    }

    public function testInvalidFactoryResultsAreRejected(): void
    {
        $loader = new CommandLoader();
        $loader->setContainer(new Container());
        $this->expectException(LogicException::class);
        $loader->resolve(static fn() => new \stdClass());
    }

    public function testResetRediscoversCommands(): void
    {
        $loader = new CommandLoader();
        $loader->setContainer(new Container());
        $discovery = $this->discovery([new Command('before')]);
        $loader->setLoaders([$discovery]);
        self::assertSame(['before'], $loader->getNames());
        $discovery->registrations = [new Command('after')];
        $loader->reset();
        self::assertSame(['after'], $loader->getNames());
        self::assertSame(2, $discovery->calls);
    }

    public function testChangingContainerInvalidatesResolvedCommands(): void
    {
        $first = new Container();
        $first->set(Dependency::class, new Dependency('first'));
        $second = new Container();
        $second->set(Dependency::class, new Dependency('second'));
        $loader = new CommandLoader();
        $loader->setContainer($first);
        $loader->setLoaders([$this->discovery([DependencyCommand::class])]);
        $before = $loader->get('test:dependency');
        $loader->setContainer($second);
        $after = $loader->get('test:dependency');
        self::assertNotSame($before, $after);
        $tester = new CommandTester($after);
        $tester->execute([]);
        self::assertStringContainsString('second', $tester->getDisplay());
    }

    public function testDynamicAvailabilityIsPreservedForLazyCommands(): void
    {
        $loader = new CommandLoader();
        $loader->setContainer(new Container());
        $loader->setLoaders([$this->discovery([DisabledCommand::class])]);
        self::assertFalse($loader->get('test:disabled')->isEnabled());
    }

    public function testRecursiveFactoriesFailExplicitly(): void
    {
        $loader = new CommandLoader();
        $loader->setContainer(new Container());
        $loader->setLoaders([$this->discovery([static function () use ($loader): Command {
            $loader->getNames();

            return new Command('recursive');
        }])]);
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Recursive command discovery');
        $loader->getNames();
    }

    public function testBundleCommandsAreAddedButNeverReplaceOthers(): void
    {
        $own = new Command('shared');
        $container = new Container();
        $container->set('console.command_loader', new FactoryCommandLoader([
            'shared' => static fn() => new Command('shared'),
            'bundle:run' => static fn() => (new Command('bundle:run'))->setAliases(['b:r']),
            'b:r' => static fn() => (new Command('bundle:run'))->setAliases(['b:r']),
        ]));
        $loader = new CommandLoader();
        $loader->setContainer($container);
        $loader->setLoaders([$this->discovery([$own]), new BundleCommandsLoader()]);

        self::assertSame(['shared', 'bundle:run', 'b:r'], $loader->getNames());
        self::assertSame($own, $loader->get('shared'));
    }

    private function discovery(array $registrations): AbstractLoader
    {
        return new class ($registrations) extends AbstractLoader {
            public int $calls = 0;

            public function __construct(public array $registrations) {}

            protected function generateCommands(): array
            {
                ++$this->calls;

                return $this->registrations;
            }
        };
    }
}
