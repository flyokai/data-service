<?php

namespace Flyokai\DataService\DataServer\ServerRunner;

use Flyokai\DataService\DataServer\RouterBuilder\RouterBuilder;
use Flyokai\DataService\DataServer\ServerBuilder\ServerBuilder;

class ConfigState
{
    use \Flyokai\DataMate\Helper\DtoTrait;
    public function __construct(
        public readonly ?RouterBuilder $routerBuilder = null,
        public readonly ?ServerBuilder $serverBuilder = null,
    ) {
    }

    public function getRouterBuilder(): RouterBuilder
    {
        return $this->routerBuilder ?? throw new \RuntimeException(
            sprintf("%s::%s is undefined", self::class, 'routerBuilder')
        );
    }

    public function getServerBuilder(): ServerBuilder
    {
        return $this->serverBuilder ?? throw new \RuntimeException(
            sprintf("%s::%s is undefined", self::class, 'serverBuilder')
        );
    }
}
