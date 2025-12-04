<?php

namespace Flyokai\DataService\DataServer\RouterBuilder;

use Flyokai\DataService\DataServer\DataServer;
use Psr\Log\LoggerInterface;
use Wtsergo\AmpChannelDispatcher\DefaultErrorHandler;
use Wtsergo\AmpChannelDispatcher\ErrorHandler;

class State
{
    use \Flyokai\DataMate\Helper\DtoTrait;

    public function __construct(
        public readonly ?DataServer $dataServer = null,
        public readonly ?LoggerInterface $logger = null,
        public readonly ErrorHandler $errorHandler = new DefaultErrorHandler,
    )
    {
    }
}
