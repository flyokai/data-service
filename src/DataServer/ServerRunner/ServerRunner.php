<?php

namespace Flyokai\DataService\DataServer\ServerRunner;

use Flyokai\DataService\DataServer\DataServer;
use Flyokai\DataService\DataServer\DataServerStatus;

interface ServerRunner
{
    /**
     * @return void
     * @throws \Exception
     */
    public function start(): void;

    public function restart(): void;

    public function stop(): void;

    /**
     * @param \Closure(DataServer):void $onStart
     * @param string $key
     */
    public function onStart(\Closure $onStart, string $key): void;

    /**
     * @param \Closure(DataServer):void $onStop
     * @param string $key
     */
    public function onStop(\Closure $onStop, string $key): void;

    public function getStatus(): ServerRunnerStatus;

    public function getServerStatus(): DataServerStatus;

    public function tuneConfig(mixed ...$args): self;
}
