<?php

namespace Flyokai\DataService\DataServer\ServerBuilder;

use Amp\Http\Server\Driver\ClientFactory;
use Amp\Socket\ServerSocketFactory;
use Flyokai\DataService\DataServer\ClientHandler\ClientHandlerFactory;
use Psr\Log\LoggerInterface as PsrLogger;

class State
{
    use \Flyokai\DataMate\Helper\DtoTrait;

    public function __construct(
        public readonly ?PsrLogger            $logger = null,
        public readonly ?ServerSocketFactory  $serverSocketFactory = null,
        public readonly ?ClientFactory        $clientFactory = null,
    )
    {
    }

    public function getLogger(): PsrLogger
    {
        return $this->logger ?? throw new \RuntimeException(
            sprintf("%s::%s is undefined", self::class, 'logger')
        );
    }

    public function getServerSocketFactory(): ServerSocketFactory
    {
        return $this->serverSocketFactory ?? throw new \RuntimeException(
            sprintf("%s::%s is undefined", self::class, 'serverSocketFactory')
        );
    }

    public function getClientFactory(): ClientFactory
    {
        return $this->clientFactory ?? throw new \RuntimeException(
            sprintf("%s::%s is undefined", self::class, 'clientFactory')
        );
    }

}
