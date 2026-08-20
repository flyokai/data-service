<?php

namespace Flyokai\DataService\DataServer;

use Amp\CompositeException;
use Amp\Http\Server\Driver\ClientFactory;
use Amp\Injector\Meta\ParameterAttribute\FactoryParameter;
use Amp\Socket\BindContext;
use Amp\Socket\ServerSocket;
use Amp\Socket\ServerSocketFactory;
use Amp\Socket\Socket;
use Amp\Socket\SocketAddress;
use Psr\Log\LoggerInterface as PsrLogger;
use Revolt\EventLoop;
use Flyokai\DataService\DataServer\ClientHandler\ClientHandler;
use function Amp\async;
use Amp\Future;
use Flyokai\AmpChannelDispatcher\ErrorHandler;
use Flyokai\AmpChannelDispatcher\RequestHandler;

class SocketDataServer implements DataServer
{
    protected DataServerStatus $status = DataServerStatus::Stopped;

    /** @var list<\Closure(DataServer):void> */
    private array $onStart = [];

    /** @var list<\Closure(DataServer):void> */
    private array $onStop = [];

    /** @var array<string, array{SocketAddress, BindContext|null}> */
    private array $addresses = [];

    /** @var list<ServerSocket> */
    private array $servers = [];

    /** @var list<ClientHandler> */
    private array $clients = [];

    public function __construct(
        #[FactoryParameter(ClientHandler::class)] protected \Closure $clientHandlerFactory,
        private readonly PsrLogger $logger,
        private readonly ServerSocketFactory $serverSocketFactory,
        private readonly ClientFactory $clientFactory,
    )
    {
    }

    public function expose(SocketAddress|string $socketAddress, ?BindContext $bindContext = null): void
    {
        if (\is_string($socketAddress)) {
            $socketAddress = SocketAddress\fromString($socketAddress);
        }

        $name = $socketAddress->toString();
        if (isset($this->addresses[$name])) {
            throw new \Error(\sprintf('Already exposing %s on data server', $name));
        }

        $this->addresses[$name] = [$socketAddress, $bindContext];
    }

    public function start(RequestHandler $requestHandler, ErrorHandler $errorHandler): void
    {
        if (empty($this->addresses)) {
            throw new \Error(\sprintf('No bind addresses specified; Call %s::expose() to add some', self::class));
        }

        if ($this->status !== DataServerStatus::Stopped) {
            throw new \Error("Cannot start data server: " . $this->status->getLabel());
        }

        $this->logger->debug("Starting data server");
        $this->status = DataServerStatus::Starting;

        try {
            $futures = [];
            foreach ($this->onStart as $onStart) {
                $futures[] = async($onStart, $this);
            }

            [$exceptions] = Future\awaitAll($futures);

            if (!empty($exceptions)) {
                throw new CompositeException($exceptions);
            }

            /**
             * @var SocketAddress $address
             * @var BindContext|null $bindContext
             */
            foreach ($this->addresses as [$address, $bindContext]) {
                $tlsContext = $bindContext?->getTlsContext();

                /** @psalm-suppress PropertyTypeCoercion */
                $this->servers[] = $this->serverSocketFactory->listen(
                    $address,
                    $bindContext?->withTlsContext($tlsContext),
                );
            }

            $this->logger->info("Started data server");
            $this->status = DataServerStatus::Started;

            foreach ($this->servers as $server) {
                $scheme = $server->getBindContext()->getTlsContext() !== null ? 'tls' : 'tcp';
                $serverName = $server->getAddress()->toString();

                $this->logger->info("Listening on {$scheme}://{$serverName}/");

                // Using short-closure to avoid Psalm bug when using a first-class callable here.
                EventLoop::queue(fn () => $this->accept($server, $requestHandler, $errorHandler));
            }
        } catch (\Throwable $exception) {
            try {
                $this->status = DataServerStatus::Started;
                $this->stop();
            } finally {
                throw $exception;
            }
        }
    }

    private function accept(
        ServerSocket $server,
        RequestHandler $requestHandler,
        ErrorHandler $errorHandler,
    ): void {
        while ($socket = $server->accept()) {
            EventLoop::queue($this->handleClient(...), $socket, $requestHandler, $errorHandler);
        }
    }

    private function handleClient(
        Socket $socket,
        RequestHandler $requestHandler,
        ErrorHandler $errorHandler,
    ): void {
        $remoteAddress = $socket->getRemoteAddress()->toString();

        try {
            $client = $this->clientFactory->createClient($socket);
            if (!$client) {
                $socket->close();
                return;
            }

            $id = $client->getId();

            if ($this->status !== DataServerStatus::Started) {
                $client->close();
                return;
            }

            $this->logger->info("Data client connected: {$remoteAddress} #{$id}", [
                'address' => $remoteAddress,
                'client' => $id,
            ]);

            $connectedAt = \hrtime(true);

            $this->clients[$id] = $clientHandler = ($this->clientHandlerFactory)(
                ...(
                    ['logger' => $this->logger]
                    +
                    [
                        'requestHandler' => $requestHandler,
                        'errorHandler' => $errorHandler,
                    ]
                )
            );

            try {
                $clientHandler->handleClient($client, $socket, $socket);
            } finally {
                $this->logger->info(\sprintf(
                    'Data client disconnected: %s #%d after %.3fs',
                    $remoteAddress,
                    $id,
                    (\hrtime(true) - $connectedAt) / 1e9,
                ), [
                    'address' => $remoteAddress,
                    'client' => $id,
                ]);

                $client->close();
                unset($this->clients[$id]);
            }
        } catch (\Throwable $exception) {
            $this->logger->error("Exception while handling client {$remoteAddress}", [
                'address' => $remoteAddress,
                'exception' => $exception,
            ]);

            $socket->close();
        }
    }

    public function stop(): void
    {
        if ($this->status === DataServerStatus::Stopped) {
            return;
        }

        if ($this->status !== DataServerStatus::Started) {
            throw new \Error("Cannot stop data server: " . $this->status->getLabel());
        }

        $this->logger->info("Stopping data server");
        $this->status = DataServerStatus::Stopping;

        foreach ($this->servers as $server) {
            $server->close();
        }

        $futures = [];
        foreach ($this->onStop as $onStop) {
            $futures[] = async($onStop, $this);
        }

        [$onStopExceptions] = Future\awaitAll($futures);

        $futures = [];
        foreach ($this->clients as $client) {
            $futures[] = async($client->stop(...));
        }

        [$driverExceptions] = Future\awaitAll($futures);

        $exceptions = \array_merge($onStopExceptions, $driverExceptions);

        $this->logger->debug("Stopped data server");
        $this->status = DataServerStatus::Stopped;

        $this->servers = [];

        if (!empty($exceptions)) {
            throw new CompositeException($exceptions);
        }
    }

    /**
     * @param \Closure(DataServer):void $onStart
     */
    public function onStart(\Closure $onStart): void
    {
        $this->onStart[] = $onStart;
    }

    /**
     * @param \Closure(DataServer):void $onStop
     */
    public function onStop(\Closure $onStop): void
    {
        $this->onStop[] = $onStop;
    }

    /**
     * May only be called when the server is running.
     *
     * @return list<ServerSocket>
     */
    public function getServers(): array
    {
        if ($this->status !== DataServerStatus::Started) {
            throw new \Error('Cannot get the list of socket servers when the data server is not running');
        }

        return $this->servers;
    }

    public function getStatus(): DataServerStatus
    {
        return $this->status;
    }
}
