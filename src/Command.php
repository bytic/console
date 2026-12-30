<?php

declare(strict_types=1);

namespace ByTIC\Console;

use ByTIC\Console\Output\OutputStyle;
use ByTIC\Console\Support\CommandFactory;
use Symfony\Component\Console\Command\Command as SymfonyCommand;
use Symfony\Component\Console\Exception\LogicException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Class Command
 *
 * @method mixed handle()
 */
abstract class Command extends SymfonyCommand
{
    use Traits\CallsCommands;
    use Traits\HasApplication;
    use Traits\InteractsWithIO;

    /**
     * @inheritDoc
     */
    public function run(InputInterface $input, OutputInterface $output): int
    {
        $this->io = new OutputStyle($input, $output);
        $this->output = $this->io;

        return parent::run($this->input = $input, $output);
    }

    /**
     * @inheritDoc
     * @noinspection PhpMissingParentCallCommonInspection
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!method_exists($this, 'handle')) {
            throw new LogicException('You must override the execute() method in the concrete command class or write a handle method.');
        }
        $result = $this->handle();
        if ($result !== null && !is_int($result)) {
            trigger_deprecation('bytic/console', '2.0', 'Returning "%s" from "%s::handle()" is deprecated, return an integer exit status or null.', get_debug_type($result), static::class);
        }

        return (int) $result;
    }

    /**
     * @param SymfonyCommand|string $command A command, its class or its registered name
     * @return SymfonyCommand
     */
    protected function resolveCommand($command)
    {
        if (is_string($command) && !class_exists($command)) {
            $application = $this->getApplication();
            if ($application === null) {
                throw new LogicException('Calling a named command requires a console application.');
            }

            return $application->find($command);
        }

        if (is_string($command)) {
            $command = CommandFactory::create($command, $this->findContainer());
        }
        if (!$command instanceof SymfonyCommand) {
            throw new LogicException('Expected a Symfony command instance, class name, or registered name.');
        }

        $command->setApplication($this->getApplication());
        $container = $this->findContainer();
        if ($command instanceof self && $container !== null) {
            $command->setContainer($container);
        }

        return $command;
    }
}
