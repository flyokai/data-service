<?php

namespace Flyokai\DataService\Resource;

use Flyokai\DataMate\Dto\DdlTableJar;
use Flyokai\DataService\DataServer\ClientHandler\ClientContext;
use Flyokai\DataServiceMessage\ClientResponse;
use Flyokai\DataServiceMessage\ServiceRequest;
use Flyokai\AmpChannelDispatcher\ErrorResponse;
use Flyokai\AmpChannelDispatcher\Helper\ResponseValidationTrait;

class RemoteDdlTableJarImpl implements RemoteDdlTableJar
{
    use ResponseValidationTrait;

    public function get(array $tables): DdlTableJar
    {
        /** @var ClientResponse\DdlTableDefinition|ErrorResponse $response */
        $response = $this->clientContext()->sendRequest(
            new ServiceRequest\DdlTableDefinition(
                array_map(fn($t) => $t->value(), $tables)
            )
        )->await();
        $this->validateResponse($response, ClientResponse\DdlTableDefinition::class);
        return $response->tableJar;
    }

    /**
     * @var \WeakReference<ClientContext>
     */
    private ?\WeakReference $clientContext = null;

    public function withClientContext(ClientContext $clientContext): static
    {
        $clone = clone $this;
        $clone->clientContext = \WeakReference::create($clientContext);
        return $clone;
    }

    public function clientContext(): ClientContext
    {
        return $this->clientContext?->get() ?? throw new \RuntimeException('Client context is not set or gone');
    }

}
