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

    /**
     * Per-session tally of dispatched request handlers, keyed by request class name.
     *
     * @var array<class-string, array{handler: class-string, count: int, seconds: float}>
     */
    private array $handlerStats = [];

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

    /**
     * Count one dispatch of $requestClassName to $handlerClassName and return the
     * running total for this session. Callers log the first invocation (return value
     * of 1) so that high-frequency requests -- IteratorContinue fires once per streamed
     * row -- cannot flood the log; the full tally is reported when the session ends.
     *
     * @param class-string $requestClassName
     * @param class-string $handlerClassName
     */
    public function countHandlerInvocation(string $requestClassName, string $handlerClassName): int
    {
        $stat = $this->handlerStats[$requestClassName] ?? ['handler' => $handlerClassName, 'count' => 0, 'seconds' => 0.0];
        $stat['count']++;
        $this->handlerStats[$requestClassName] = $stat;

        return $stat['count'];
    }

    /**
     * @param class-string $requestClassName
     */
    public function addHandlerDuration(string $requestClassName, float $seconds): void
    {
        if (isset($this->handlerStats[$requestClassName])) {
            $this->handlerStats[$requestClassName]['seconds'] += $seconds;
        }
    }

    /**
     * @return array<class-string, array{handler: class-string, count: int, seconds: float}>
     */
    public function getHandlerStats(): array
    {
        return $this->handlerStats;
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
