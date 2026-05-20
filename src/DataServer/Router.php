<?php

namespace Flyokai\DataService\DataServer;

use MJS\TopSort\Implementations\ArraySort;
use MJS\TopSort\TopSortInterface;
use Psr\Log\LoggerInterface;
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
            return $this->errorHandler->handleError(
                message: sprintf('Cannot find handler for %s', $requestClassName),
                request: $request
            );
        }
        $requestHandler = $this->routes[$requestClassName];
        try {
            return $requestHandler->handleRequest($request);
        } finally {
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
