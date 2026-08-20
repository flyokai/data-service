<?php

namespace Flyokai\DataService\DataServer\ClientHandler;

use Amp\ByteStream\ReadableStream;
use Amp\ByteStream\StreamChannel;
use Amp\ByteStream\WritableStream;
use Amp\DeferredCancellation;
use Amp\DeferredFuture;
use Amp\Http\Server\ClientException;
use Amp\Http\Server\Driver\Client;
use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use Amp\Serialization\SerializationException;
use Amp\Sync\ChannelException;
use Amp\Sync\LocalMutex;
use Amp\Sync\Mutex;
use GuzzleHttp\Psr7\ServerRequest as GuzzleServerRequest;
use League\OAuth2\Server\Exception\OAuthServerException;
use Psr\Http\Message\ServerRequestFactoryInterface as PsrServerRequestFactory;
use Psr\Log\LoggerInterface;
use Flyokai\OauthServer\ResourceServerProvider;
use Flyokai\DataService\DataServer\Middleware\ClientContext as ClientContextMiddleware;
use Flyokai\DataServiceMessage\Request as ServiceDataRequest;
use Flyokai\DataServiceMessage\Response as ServiceDataResponse;
use Flyokai\AmpChannelDispatcher\DefaultDispatcherChannel;
use Flyokai\AmpChannelDispatcher\DefaultErrorHandler;
use Flyokai\AmpChannelDispatcher\ErrorHandler;
use Flyokai\AmpChannelDispatcher\FatalErrorResponse;
use Flyokai\AmpChannelDispatcher\Message;
use Flyokai\AmpChannelDispatcher\Request;
use Flyokai\AmpChannelDispatcher\RequestHandler;
use function Flyokai\AmpChannelDispatcher\stackMiddleware;

class ClientHandlerImpl implements ClientHandler
{
    protected PsrServerRequestFactory $psrServerRequestFactory;

    private bool $stopping = false;

    private int $requestCount = 0;

    private Client $client;
    private ?ClientContext $clientContext = null;

    private static ?TimeoutQueue $timeoutQueue = null;
    private static ?ErrorHandler $defaultErrorHandler = null;

    private StreamChannel $channel;

    private readonly DeferredCancellation $deferredCancellation;

    protected DeferredFuture $onStop;

    public function __construct(
        #[ServiceParameter] protected readonly ResourceServerProvider $resourceServerProvider,
        protected readonly RequestHandler $requestHandler,
        protected readonly ErrorHandler $errorHandler,
        protected readonly LoggerInterface $logger,
        protected readonly int $streamTimeout = self::DEFAULT_STREAM_TIMEOUT,
        protected readonly int $connectionTimeout = self::DEFAULT_CONNECTION_TIMEOUT,
        protected Mutex $mutex = new LocalMutex
    ) {
        $this->deferredCancellation = new DeferredCancellation();
        $this->psrServerRequestFactory = $this->psrServerRequestFactory();
        $this->onStop = new DeferredFuture;
    }

    public function handleClient(Client $client, ReadableStream $readableStream, WritableStream $writableStream): void
    {
        /** @psalm-suppress RedundantPropertyInitializationCheck */
        \assert(!isset($this->client));

        /** @psalm-suppress RedundantCondition */
        \assert($this->logger->debug(\sprintf(
                "Handling data requests from %s #%d",
                $client->getRemoteAddress()->toString(),
                $client->getId(),
            )) || true);

        $this->client = $client;

        $this->channel = new StreamChannel($readableStream, $writableStream);
        $this->clientContext = $context = new ClientContext(client: $client, clientHandler: $this);

        $this->insertTimeout();

        try {

            $context = $this->handleAccessToken($context);
            $this->removeTimeout();

            $requestHandler = stackMiddleware(
                $this->requestHandler,
                new ClientContextMiddleware($context)
            );

            $dispatcher = new \Flyokai\AmpChannelDispatcher\Dispatcher(
                channel: new DefaultDispatcherChannel($this->channel),
                requestHandler: $requestHandler,
                errorHandler: $this->errorHandler,
                logger: $this->logger,
                readLoopCallback: function (Message $message): void {
                    $this->requestCount++;
                    $this->updateTimeout();
                }
            );

            $context->setDispatcher($dispatcher);
            $this->insertTimeout();

            $dispatcher->run();

        } catch (ClientException|OAuthServerException $exception) {
            $this->sendErrorResponse($exception, $request ?? null);
        } catch (ChannelException) {
            // Client disconnected, finally block will clean up.
        } catch (\Throwable $exception) {
            $this->logger->error("$exception");
            $this->sendFatalErrorResponse($exception, $request ?? null, true);
        } finally {
            $this->removeTimeout();
            $handlerStats = $this->clientContext?->getHandlerStats() ?? [];
            $this->logger->info(\sprintf(
                'Data client session ended: %s #%d, %d request(s) handled; handlers: %s',
                $this->client->getRemoteAddress()->toString(),
                $this->client->getId(),
                $this->requestCount,
                self::summariseHandlerStats($handlerStats),
            ), [
                'address' => $this->client->getRemoteAddress()->toString(),
                'client' => $this->client->getId(),
                'requests' => $this->requestCount,
                'handlers' => $handlerStats,
            ]);
            \assert($this->logger->debug(\sprintf(
                "Stopping data server handler @ %s #%d",
                $this->client->getRemoteAddress()->toString(),
                $this->client->getId(),
            )) || true);
            $this->deferredCancellation->cancel();
        }
    }

    /**
     * Render the per-session handler tally collected by the Router: which handler ran,
     * how often, and how long it spent in total. Class names are shortened to their last
     * two namespace segments to keep the line readable -- the log context carries the
     * full names.
     *
     * @param array<class-string, array{handler: class-string, count: int, seconds: float}> $handlerStats
     */
    private static function summariseHandlerStats(array $handlerStats): string
    {
        if (!$handlerStats) {
            return 'none';
        }

        $parts = [];
        foreach ($handlerStats as $requestClassName => $stat) {
            $parts[] = \sprintf(
                '%s->%s x%d (%.3fs)',
                self::shortClassName($requestClassName),
                self::shortClassName($stat['handler']),
                $stat['count'],
                $stat['seconds'],
            );
        }

        return \implode(', ', $parts);
    }

    private static function shortClassName(string $className): string
    {
        $segments = \explode('\\', $className);

        return \implode('\\', \array_slice($segments, -2));
    }

    private function sendFatalErrorResponse(\Throwable $exception, ?Request $request=null, bool $unexpected=false): void
    {
        $message = !$unexpected
            ? $exception->getMessage()
            : sprintf('Unexpected error during "%s" data request handling', \get_debug_type($request))
        ;
        $code = !$unexpected ? (int)$exception->getCode() : 0;
        $response = new FatalErrorResponse($message, $code, $request?->id());
        $this->channel->send($response);
    }

    private function sendErrorResponse(\Throwable $exception, ?Request $request=null, bool $unexpected=false): void
    {
        $message = !$unexpected
            ? $exception->getMessage()
            : sprintf('Unexpected error during "%s" data request handling', \get_debug_type($request))
        ;
        $code = !$unexpected ? (int)$exception->getCode() : 0;
        $response = $this->errorHandler->handleError($message, $code, $request);
        $this->channel->send($response);
    }

    public function __destruct()
    {
        $this->stop();
    }

    public function stop(): void
    {
        if (!$this->stopping) {
            $this->stopping = true;
            $this->clientContext?->getDispatcher()?->stop();
            if (!$this->onStop->isComplete()) {
                $this->onStop->complete();
            }
        }
    }

    public function onStop(\Closure $onStop): void
    {
        $this->onStop->getFuture()->finally($onStop);
    }

    final protected static function getTimeoutQueue(): TimeoutQueue
    {
        return self::$timeoutQueue ??= new TimeoutQueue();
    }

    private function insertTimeout(): void
    {
        self::getTimeoutQueue()->insert(
            $this->clientContext,
            0,
            static function (ClientContext $clientContext): void {
                // The first insertTimeout() runs before the dispatcher exists -- handleClient()
                // inserts ahead of handleAccessToken() -- and dispatcher() throws rather than
                // returning null when it is unset. The timeout is dispatched through
                // async()->ignore(), so that exception was swallowed and client->close() below
                // was never reached: the socket and its ClientContext leaked and the session
                // never logged a disconnect. Use the nullable accessor, and close regardless of
                // what stopping the dispatcher does.
                try {
                    $clientContext->getDispatcher()?->stop();
                } finally {
                    $clientContext->client->close();
                }
            },
            $this->connectionTimeout,
        );
    }

    private function updateTimeout(): void
    {
        self::getTimeoutQueue()->update($this->clientContext, 0, $this->connectionTimeout);
    }

    private function removeTimeout(): void
    {
        self::getTimeoutQueue()->remove($this->clientContext, 0);
    }

    private static function getDefaultErrorHandler(): ErrorHandler
    {
        return self::$defaultErrorHandler ??= new DefaultErrorHandler();
    }

    /**
     * @throws ClientException
     * @throws SerializationException
     * @throws ChannelException
     * @throws OAuthServerException
     */
    private function handleAccessToken(ClientContext $context): ClientContext
    {
        $request = $this->channel->receive($this->deferredCancellation->getCancellation());
        if (!$request instanceof ServiceDataRequest\AccessToken) {
            throw new ClientException(
                $this->client,
                sprintf(
                    'Expected %s request, provided %s',
                    ServiceDataRequest\AccessToken::class,
                    \get_debug_type($request)
                )
            );
        } else {
            $psrRequest = $this->psrServerRequestFactory
                ->createServerRequest('GET', '/')
                ->withHeader('authorization', $request->token)
            ;
            $psrRequest = $this->resourceServerProvider->get()->validateAuthenticatedRequest($psrRequest);
            $oauthClientId = $psrRequest->getAttribute('oauth_client_id');
            $context->setOauthClientId($oauthClientId);
            $this->logger->info(\sprintf(
                'Data client authenticated: %s #%d oauth_client_id=%s',
                $this->client->getRemoteAddress()->toString(),
                $this->client->getId(),
                (string) $oauthClientId,
            ), [
                'address' => $this->client->getRemoteAddress()->toString(),
                'client' => $this->client->getId(),
                'oauth_client_id' => $oauthClientId,
            ]);
            $response = new ServiceDataResponse\AccessGranted(requestId: $request->id());
            $this->channel->send($response);
        }
        $this->updateTimeout();
        return $context;
    }

    private function psrServerRequestFactory(): PsrServerRequestFactory
    {
        return new class implements PsrServerRequestFactory {
            public function createServerRequest(string $method, $uri, array $serverParams = []): GuzzleServerRequest
            {
                return new GuzzleServerRequest($method, $uri);
            }
        };
    }

}
