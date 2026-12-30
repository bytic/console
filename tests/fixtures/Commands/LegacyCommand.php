<?php

declare(strict_types=1);

namespace ByTIC\Console\Tests\Fixtures\Commands;

use ByTIC\Console\Command;

/**
 * A command written for 1.x: untyped properties and overridden helpers.
 */
class LegacyCommand extends Command
{
    protected $container;
    protected $input;
    protected $output;
    protected $io;
    protected $verbosity = 32;
    protected $verbosityMap = ['v' => 64, 'normal' => 32];

    protected function configure(): void
    {
        $this->setName('test:legacy');
    }

    protected function handle()
    {
        $this->output->title('Title');
        $this->info(12);
        $this->table(['a'], new \ArrayObject([['cell']]));
        $this->line($this->getFromContainer('legacy.value'));
    }

    public function info($string, $verbosity = null)
    {
        parent::info($string, $verbosity);
    }

    public function call($command, array $arguments = [])
    {
        return parent::call($command, $arguments);
    }

    public function argument($key = null)
    {
        return parent::argument($key);
    }

    protected function parseVerbosity($level = null)
    {
        return parent::parseVerbosity($level);
    }

    protected function resolveCommand($command)
    {
        return parent::resolveCommand($command);
    }

    public function getContainer()
    {
        return parent::getContainer();
    }
}
