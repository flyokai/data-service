<?php

namespace Flyokai\DataService\DataServer\RouterBuilder;

use Flyokai\AmpChannelDispatcher\Middleware;
use Flyokai\AmpChannelDispatcher\RequestHandler;

interface RouterBuilder
{
    public function addRoute(
        string $requestClassName,
        RequestHandler $requestHandler
    ): self;

    public function addMiddleware(
        Middleware $middleware,
        string $name,
        array $before = [],
        array $after = [],
        array $depends = [],
    ): void;

    public function tune(mixed ...$args): void;
    public function build(): RequestHandler;
}
