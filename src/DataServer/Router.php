<?php

namespace Flyokai\DataService\DataServer;

use MJS\TopSort\Implementations\ArraySort;
use MJS\TopSort\TopSortInterface;
use Psr\Log\LoggerInterface;
use Flyokai\DataService\DataServer\ClientHandler\ClientContext;
use Flyokai\DataService\RequestHandler\HandlerGuard;
use Flyokai\AmpChannelDispatcher\ErrorHandler;
use Flyokai\AmpChannelDispatcher\Middleware;
use Flyokai\AmpChannelDispatcher\Request;
use Flyokai\AmpChannelDispatcher\RequestHandler;
use Flyokai\AmpChannelDispatcher\Response;
use function Flyokai\AmpChannelDispatcher\stackMiddleware;

class Router implements RequestHandler
{
    private bool $running = false;

    /**
     * @var array<class-string, RequestHandler>
     */
    private array $routes = [];

    /**
     * Handler class name per route, captured before onStart() replaces the routed
     * handler with its middleware stack (and unwrapped from the HandlerGuard
     * delegator), so logging can name the handler that actually does the work.
     *
     * @var array<class-string, class-string>
     */
    private array $routeHandlerNames = [];

    /**
     * Fallback invocation tally for requests dispatched without a client context.
     * Bounded by the number of registered routes, so it cannot grow unbounded.
     *
     * @var array<class-string, int>
     */
    private array $handlerInvocations = [];

    /** @var list<Middleware> */
    private array $middlewares = [];

    public function __construct(
        DataServer                       $dataServer,
        private readonly LoggerInterface $logger,
        private readonly ErrorHandler    $errorHandler,
    ) {
        $dataServer->onStart($this->onStart(...));
        $dataServer->onStop($this->onStop(...));

    }

    public function handleRequest(Request $request): Response
    {
        $requestClassName = get_class($request);
        if (!isset($this->routes[$requestClassName])) {
            $this->logger->warning(sprintf('Cannot find data handler for %s', $requestClassName), [
                'request_class' => $requestClassName,
            ]);
            return $this->errorHandler->handleError(
                message: sprintf('Cannot find handler for %s', $requestClassName),
                request: $request
            );
        }
        $requestHandler = $this->routes[$requestClassName];
        $handlerClassName = $this->routeHandlerNames[$requestClassName] ?? \get_class($requestHandler);

        $clientContext = $request->getAttribute('clientContext');
        $clientContext = $clientContext instanceof ClientContext ? $clientContext : null;
        $count = $clientContext
            ? $clientContext->countHandlerInvocation($requestClassName, $handlerClassName)
            : ($this->handlerInvocations[$requestClassName] = ($this->handlerInvocations[$requestClassName] ?? 0) + 1);

        // Log before dispatching, not after: a handler that never returns (see the
        // LinkPool note below) then still leaves its name as the last line in the log.
        // Only the first invocation is logged -- IteratorContinue fires once per streamed
        // row, so logging every dispatch would bury everything else. ClientHandlerImpl
        // reports the full per-handler tally when the client session ends.
        if ($count === 1) {
            $this->logger->info(sprintf(
                'Data handler invoked: %s -> %s%s',
                $requestClassName,
                $handlerClassName,
                $clientContext ? sprintf(' (client #%d)', $clientContext->getId()) : '',
            ), [
                'request_class' => $requestClassName,
                'handler' => $handlerClassName,
                'client' => $clientContext?->getId(),
                'oauth_client_id' => $clientContext?->getOauthClientId(),
            ]);
        }

        /** @psalm-suppress RedundantCondition */
        \assert($this->logger->debug(sprintf(
            'Data handler dispatch #%d: %s -> %s',
            $count,
            $requestClassName,
            $handlerClassName,
        )) || true);

        $startedAt = \hrtime(true);
        try {
            return $requestHandler->handleRequest($request);
        } catch (\Throwable $exception) {
            // The dispatcher logs the message but not which handler produced it. Keep the
            // trace out of the context (it would dwarf every other line in cluster.log) and
            // expose it the way the dispatcher does: assert-wrapped, so dev only.
            $this->logger->error(sprintf(
                'Data handler %s failed for %s: %s: %s',
                $handlerClassName,
                $requestClassName,
                \get_class($exception),
                $exception->getMessage(),
            ), [
                'request_class' => $requestClassName,
                'handler' => $handlerClassName,
                'client' => $clientContext?->getId(),
                'exception_class' => \get_class($exception),
            ]);
            /** @psalm-suppress RedundantCondition */
            \assert($this->logger->debug("$exception") || true);
            throw $exception;
        } finally {
            $clientContext?->addHandlerDuration($requestClassName, (\hrtime(true) - $startedAt) / 1e9);

            // Mirror HandlerGuardImpl + Cluster\Channel\RootRequestHandler: force refcount-cycle
            // collection so the LinkPool's PooledLink (held inside the repository's
            // Adapter → Driver → Connection chain) gets destructed promptly. Without this,
            // data-service handlers (e.g. ListOffersForProductHandler) accumulate links from
            // their direct-DB queries until the per-worker LinkPool saturates and the next
            // pull() hangs forever. Confirmed 2026-05-19 with chreq-trace: handler reaches
            // SellerRepositoryImpl::get() which calls tableGateway->select() — that select()
            // blocks in LinkPool::pull() with no further log line, downstream of 4 already-leaked
            // links from the preceding offer/price/stock direct-DB queries in the handler.
            \gc_collect_cycles();
        }
    }

    public function addRoute(
        string $requestClassName,
        RequestHandler $requestHandler
    ): void {
        if ($this->running) {
            throw new \Error(
                "Cannot add routes once the server has started"
            );
        }

        $this->routes[$requestClassName] = $requestHandler;
        $this->routeHandlerNames[$requestClassName] = self::resolveHandlerName($requestHandler);
    }

    /**
     * Unwrap HandlerGuard delegators so the route reports the handler that holds the
     * business logic rather than the guard wrapping it.
     *
     * @return class-string
     */
    private static function resolveHandlerName(RequestHandler $requestHandler): string
    {
        while ($requestHandler instanceof HandlerGuard) {
            try {
                $delegate = $requestHandler->delegate();
            } catch (\Throwable) {
                break;
            }
            if ($delegate === $requestHandler) {
                break;
            }
            $requestHandler = $delegate;
        }

        return \get_class($requestHandler);
    }

    public function addMiddleware(
        Middleware $middleware,
        string $name,
        array $before = [],
        array $after = [],
        array $depends = [],
    ): void
    {
        if ($this->running) {
            throw new \Error("Cannot add middleware after the server has started");
        }

        $this->middlewares[$name] = [
            'middleware' => $middleware,
            'before' => $before,
            'after' => $after,
            'depends' => $depends,
        ];
    }

    private function prepareMiddlewares(): void
    {
        foreach ($this->middlewares as $name => $item) {
            foreach ($item['before'] as $before) {
                if (isset($this->middlewares[$before])) {
                    $this->middlewares[$before]['depends'] = self::mergeDepends(
                        $this->middlewares[$before]['depends'],
                        [$name]
                    );
                }
            }
            $this->middlewares[$name]['depends'] = self::mergeDepends(
                $this->middlewares[$name]['depends'],
                $item['after']
            );
        }
        foreach ($this->middlewares as $name=>$item) {
            self::middlewareSorter()->add($name, $item['depends']);
        }
        $sortedNames = self::middlewareSorter()->sort();
        $middlewares = [];
        foreach ($sortedNames as $name) {
            $middlewares[] = $this->middlewares[$name]['middleware'];
        }
        $this->middlewares = $middlewares;
    }

    private static ?TopSortInterface $middlewareSorter = null;
    private static function middlewareSorter(): TopSortInterface
    {
        self::$middlewareSorter ??= new ArraySort;
        return self::$middlewareSorter;
    }

    private static function mergeDepends(array $depends, array $merge): array
    {
        $depends = array_filter(array_unique(array_merge($depends, $merge)));
        return $depends;
    }

    private function onStart(DataServer $dataServer): void
    {
        if ($this->running) {
            throw new \Error("Router already started");
        }

        $this->running = true;

        if (!$this->routes) {
            $this->logger->notice("No routes registered");
            return;
        }

        $this->prepareMiddlewares();

        foreach ($this->routes as $requestClassName => $requestHandler) {
            $requestHandler = stackMiddleware($requestHandler, ...$this->middlewares);
            $this->routes[$requestClassName] = $requestHandler;
        }
    }

    private function onStop(DataServer $dataServer): void
    {
        $this->running = false;
    }

}
