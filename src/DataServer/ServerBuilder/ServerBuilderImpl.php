<?php

namespace Flyokai\DataService\DataServer\ServerBuilder;

use Amp\Injector\Meta\ParameterAttribute\FactoryParameter;
use Flyokai\DataService\DataServer\DataServer;
use Flyokai\AmpChannelDispatcher\DefaultErrorHandler;
use Flyokai\AmpChannelDispatcher\ErrorHandler;
use Amp\Socket\BindContext;
use Amp\Socket\SocketAddress;

class ServerBuilderImpl implements ServerBuilder
{
    /**
     * @var array<array{'address': SocketAddress|string, 'context': BindContext|null}>
     */
    private array $addressList = [];

    public function __construct(
        #[FactoryParameter(DataServer::class)] protected \Closure $dataServerFactory,
        private State $state = new State,
        private ErrorHandler $errorHandler = new DefaultErrorHandler
    ) {
    }

    /**
     * @return DataServer
     */
    public function build(): DataServer
    {
        $this->assertState();
        $ctorParams = $this->state->children();
        $server = ($this->dataServerFactory)(...$ctorParams);
        foreach ($this->addressList as $address) {
            $server->expose($address['address'], $address['context']);
        }
        return $server;
    }

    public function getErrorHandler(): ErrorHandler
    {
        return $this->errorHandler;
    }

    public function setErrorHandler(ErrorHandler $errorHandler): self
    {
        $this->errorHandler = $errorHandler;
        return $this;
    }

    public function addAddress(SocketAddress|string $socketAddress, ?BindContext $bindContext = null): self
    {
        $this->addressList[] = [
            'address' => $socketAddress,
            'context' => $bindContext
        ];
        return $this;
    }

    private function assertState(): void
    {
        $requiredParams = [
            'logger', 'serverSocketFactory'
        ];
        foreach ($requiredParams as $param) {
            if (!$this->state->{$param}) {
                throw InvalidStateException::fromParameter($param);
            }
        }
        if (empty($this->addressList)) {
            throw InvalidStateException::withHelp(
                'addressList',
                'No data-service listen address configured. Set "data_service.address" in storage/flyok.config.json (e.g. "0.0.0.0:9000"), or pass --data-service-address during install.'
            );
        }
    }

    public function tune(mixed ...$args): void
    {
        $this->state = $this->state->cloneWith(...$args);
    }
}
