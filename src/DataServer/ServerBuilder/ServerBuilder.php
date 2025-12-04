<?php

namespace Flyokai\DataService\DataServer\ServerBuilder;

use Amp\Socket\BindContext;
use Amp\Socket\SocketAddress;
use Flyokai\DataService\DataServer\DataServer;
use Wtsergo\AmpChannelDispatcher\ErrorHandler;

interface ServerBuilder
{
    public function getErrorHandler(): ErrorHandler;
    public function setErrorHandler(ErrorHandler $errorHandler): self;
    public function addAddress(SocketAddress|string $socketAddress, ?BindContext $bindContext = null): self;
    public function tune(mixed ...$args): void;
    public function build(): DataServer;
}
