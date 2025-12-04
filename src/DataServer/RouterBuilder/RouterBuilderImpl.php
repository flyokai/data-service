<?php

namespace Flyokai\DataService\DataServer\RouterBuilder;

use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use Flyokai\DataService\DataServer\Router;
use Flyokai\DataService\RequestHandler\HandlerGuard;
use Wtsergo\AmpChannelDispatcher\Middleware;
use Wtsergo\AmpChannelDispatcher\RequestHandler;

class RouterBuilderImpl implements RouterBuilder
{
    /**
     * @var array<int, array<string, mixed>>
     */
    private array $routes = [];

    /** @var array<string, array{'middleware': Middleware,'before': string[],'after': string[],'depends': string[]}> */
    private array $middlewares = [];

    public function __construct(
        #[ServiceParameter] private HandlerGuard $handlerGuard,
        private State $state = new State
    ) {
    }

    public function addRoute(string $requestClassName, RequestHandler $requestHandler): self
    {
        $this->routes[$requestClassName] = [
            'requestClassName' => $requestClassName,
            'requestHandler' => $this->handlerGuard->createDelegator($requestHandler)
        ];
        return $this;
    }

    public function addMiddleware(
        Middleware $middleware,
        string $name,
        array $before = [],
        array $after = [],
        array $depends = [],
    ): void
    {
        $this->middlewares[$name] = [
            'middleware' => $middleware,
            'before' => $before,
            'after' => $after,
            'depends' => $depends,
        ];
    }

    /**
     * @return RequestHandler
     */
    public function build(): RequestHandler
    {
        $this->assertState();
        $router = new Router(...$this->state->children());
        foreach ($this->routes as $routeInfo) {
            $router->addRoute(...$routeInfo);
        }
        foreach ($this->middlewares as $name=>$item) {
            $router->addMiddleware(...(['name'=>$name]+$item));
        }
        return $router;
    }

    private function assertState(): void
    {
        $requiredParams = [
            'logger', 'dataServer', 'errorHandler'
        ];
        foreach ($requiredParams as $param) {
            if (!$this->state->{$param}) {
                throw InvalidStateException::fromParameter($param);
            }
        }
    }

    public function tune(mixed ...$args): void
    {
        $this->state = $this->state->cloneWith(...$args);
    }
}
