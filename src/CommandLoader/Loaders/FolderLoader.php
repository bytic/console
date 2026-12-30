<?php

declare(strict_types=1);

namespace ByTIC\Console\CommandLoader\Loaders;

use ReflectionClass;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Finder\Finder;

class FolderLoader extends AbstractLoader
{
    /** @var list<string>|null */
    protected $folders = null;

    /** @var array<string, string> */
    protected array $namespaces = [];

    private bool $isConventional = false;

    /** @return list<string> */
    public function getFolders(): array
    {
        if ($this->folders === null) {
            $this->initFolders();
        }

        return $this->folders ?? [];
    }

    /** @param list<string> $folders */
    public function setFolders(array $folders): void
    {
        foreach ($folders as $folder) {
            if (!is_dir($folder)) {
                trigger_deprecation('bytic/console', '2.0', 'The command directory "%s" does not exist, it is ignored. This will be an error in 3.0.', $folder);
            }
        }
        $this->folders = $folders;
        $this->namespaces = [];
        $this->isConventional = false;
        $this->reset();
    }

    /** @param array<string, string> $namespaces Directory => namespace prefix. */
    public function setNamespaces(array $namespaces): void
    {
        $this->setFolders(array_keys($namespaces));
        $this->namespaces = $namespaces;
    }

    public function reset(): void
    {
        parent::reset();
        if ($this->isConventional) {
            $this->folders = null;
            $this->isConventional = false;
        }
    }

    /**
     * Sets the application's Console folder, when no folders were given.
     *
     * @return void
     */
    protected function initFolders()
    {
        $container = $this->getContainer();
        $this->folders = $container->has('path')
            ? [$container->get('path') . DIRECTORY_SEPARATOR . 'Console']
            : [];
        $this->isConventional = true;
    }

    protected function generateCommands(): array
    {
        $paths = array_filter(array_unique($this->getFolders()), 'is_dir');

        return $paths === [] ? [] : $this->loadCommandsFromPaths($paths);
    }

    /**
     * @param array<string> $paths
     * @return list<class-string<Command>>
     */
    protected function loadCommandsFromPaths($paths)
    {
        $commands = [];
        foreach ($paths as $folder) {
            $base = realpath($folder);
            $namespace = $this->namespaces[$folder] ?? null;
            if ($namespace === null) {
                $container = $this->getContainer();
                if (!$container->has('path') || !$container->has('app')) {
                    throw new \LogicException('Folder discovery requires path/app services or explicit namespace mappings.');
                }
                $base = realpath((string) $container->get('path'));
                $namespace = $container->get('app')->getRootNamespace();
            }

            foreach ((new Finder())->in($folder)->files()->name('*.php')->sortByName() as $file) {
                $path = $file->getRealPath();
                if ($base === false || $path === false || !str_starts_with($path, $base . DIRECTORY_SEPARATOR)) {
                    trigger_deprecation('bytic/console', '2.0', 'The command file "%s" is outside its namespace directory, it is ignored. Use setNamespaces().', $file->getPathname());
                    continue;
                }
                $relative = substr($path, strlen($base) + 1, -4);
                $class = rtrim($namespace, '\\') . '\\' . str_replace(DIRECTORY_SEPARATOR, '\\', $relative);
                if (!class_exists($class) && !interface_exists($class, false) && !trait_exists($class, false) && !enum_exists($class, false)) {
                    trigger_deprecation('bytic/console', '2.0', 'The command file "%s" does not autoload as "%s", it is ignored.', $path, $class);
                    continue;
                }
                if (is_subclass_of($class, Command::class) && !(new ReflectionClass($class))->isAbstract()) {
                    $commands[] = $class;
                }
            }
        }

        return $commands;
    }
}
