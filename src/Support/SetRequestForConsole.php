<?php

declare(strict_types=1);

namespace ByTIC\Console\Support;

use Nip\Container\Container;
use Nip\Http\Request;
use Nip\Router\RequestContext;

class SetRequestForConsole
{
    private static ?Container $container = null;

    /**
     * @param Container $container
     * @return void
     */
    public static function bootstrap($container)
    {
        self::$container = $container;
        try {
            $uri = (string) static::detectUrl();
        } finally {
            self::$container = null;
        }
        $components = parse_url($uri);
        if ($components === false || !isset($components['scheme'], $components['host'])) {
            trigger_deprecation('bytic/console', '2.0', 'The app.url "%s" is not a full URL, add the scheme and the host. This will be an error in 3.0.', $uri);
        }

        $server = $_SERVER;
        if (isset($components['path'])) {
            $server['SCRIPT_FILENAME'] = $components['path'];
            $server['SCRIPT_NAME'] = $components['path'];
        }
        $request = Request::create($uri, 'GET', [], [], [], $server);
        Request::instance($request);
        $container->set('request', $request);

        if ($container->has('router')) {
            $context = (new RequestContext())->fromRequest($request);
            $container->get('router')->setContext($context);
        }
    }

    /**
     * @return string
     */
    protected static function detectUrl()
    {
        $container = self::$container ?? Container::getInstance();
        if (!$container->has('config')) {
            return 'http://localhost';
        }

        return $container->get('config')->get('app.url', 'http://localhost');
    }
}
