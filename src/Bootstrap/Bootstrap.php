<?php

namespace Flyokai\DataService\Bootstrap;

use Flyokai\Application\Bootstrap\CompositionBootstrap;
use Flyokai\Application\Bootstrap\ModuleBootstrap;

class Bootstrap implements ModuleBootstrap
{
    use CompositionBootstrap;
    public function __construct(
        /** @var array<string, ModuleBootstrap> **/
        private array $composition = [
            'base' => new BaseBootstrap,
            'worker' => new WorkerBootstrap,
            'web' => new WebBootstrap,
            'cli' => new CliBootstrap,
            'setup' => new SetupBootstrap,
        ]
    ) {
    }

    /**
     * @return ModuleBootstrap[]
     */
    protected function modules(): array
    {
        return $this->composition;
    }

}
