<?php

namespace Flyokai\DataService\DataServer;

use Flyokai\AmpChannelDispatcher\ErrorHandler;
use Flyokai\AmpChannelDispatcher\RequestHandler;

interface DataServer
{
    public function start(RequestHandler $requestHandler, ErrorHandler $errorHandler): void;

    public function stop(): void;

    /**
     * @param \Closure(DataServer):void $onStart
     */
    public function onStart(\Closure $onStart): void;

    /**
     * @param \Closure(DataServer):void $onStop
     */
    public function onStop(\Closure $onStop): void;

    public function getStatus(): DataServerStatus;
}
