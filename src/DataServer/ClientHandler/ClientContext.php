<?php

namespace Flyokai\DataService\DataServer\ClientHandler;

use Amp\Future;
use Amp\Http\Server\Driver\Client;
use Amp\Pipeline\ConcurrentIterator;
use Flyokai\AmpChannelDispatcher\Request;
use Flyokai\AmpChannelDispatcher\Dispatcher;

class ClientContext
{
    /**
     * @var \WeakReference<Dispatcher>|null
     */
    private ?\WeakReference $dispatcherRef = null;

    /**
     * @var \WeakReference<ClientHandler>|null
     */
    private ?\WeakReference $clientHandlerRef = null;

    public function __construct(
        public readonly Client $client,
        private ?string        $oauth_client_id = null,
        ?Dispatcher            $dispatcher = null,
        ?ClientHandler         $clientHandler = null,
    )
    {
        if ($dispatcher) $this->setDispatcher($dispatcher);
        if ($clientHandler) $this->setClientHandler($clientHandler);
    }

    public function getId()
    {
        return $this->client->getId();
    }

    public function setClientHandler(ClientHandler $clientHandler): void
    {
        $this->clientHandlerRef = \WeakReference::create($clientHandler);
    }

    public function setDispatcher(Dispatcher $dispatcher): void
    {
        $this->dispatcherRef = \WeakReference::create($dispatcher);
    }

    public function getDispatcher(): ?Dispatcher
    {
        return $this->dispatcherRef?->get();
    }

    public function dispatcher(): Dispatcher
    {
        return $this->dispatcherRef?->get()
            ?? throw new ClientHandlerException('Client dispatcher is gone or not setup');
    }

    public function addLocalIterator(ConcurrentIterator $iterator): int
    {
        return $this->dispatcher()->addLocalIterator($iterator);
    }

    public function getLocalIterator(int $id): ?ConcurrentIterator
    {
        return $this->dispatcher()->getLocalIterator($id);
    }

    public function clientHandler(): ?ClientHandler
    {
        return $this->clientHandlerRef?->get()
            ?? throw new ClientHandlerException('Client handler is gone or not setup');
    }

    public function sendRequest(Request $request): ?Future
    {
        if (!$this->dispatcher()) {
            throw new ClientHandlerException('Client dispatcher is gone or not setup');
        }
        return $this->dispatcher()->sendRequest($request);
    }

    public function setOauthClientId(string $oauth_client_id): void
    {
        $this->oauth_client_id = $oauth_client_id;
    }

    public function getOauthClientId(): ?string
    {
        return $this->oauth_client_id;
    }
}
