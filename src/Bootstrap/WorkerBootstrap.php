<?php

namespace Flyokai\DataService\Bootstrap;

use Amp\Cluster\Cluster;
use Amp\Http\Server\Driver\SocketClientFactory;
use Amp\Injector\Application as AmpApplication;
use Psr\Log\LoggerInterface;
use Flyokai\Application\Bootstrap\Bootstrap as RootBootstrap;
use Flyokai\Application\Bootstrap\ModuleBootstrap;
use Flyokai\Application\Bootstrap\Type\Web as TypeWeb;
use Flyokai\Application\Bootstrap\Type\Worker as TypeWorker;
use Flyokai\DataService\DataServer\RequestHandler as MyRequestHandler;
use Flyokai\DataService\DataServer\RouterBuilder\RouterBuilder;
use Flyokai\DataService\DataServer\ServerBuilder\ServerBuilder;
use Flyokai\DataService\DataServer\ServerRunner\Config as ServerRunnerConfig;
use Flyokai\DataServiceMessage\Request as ServiceRequest;
use Wtsergo\AmpChannelDispatcher\Request;
use Wtsergo\AmpChannelDispatcher\RequestHandler;

class WorkerBootstrap implements ModuleBootstrap, TypeWorker
{
    public function __construct(
        protected ModuleBootstrap&TypeWeb $webBootstrap = new WebBootstrap
    )
    {
    }

    public function init(RootBootstrap $rootBootstrap): void
    {
        $this->webBootstrap->init($rootBootstrap);
        $rootBootstrap->addDiConfigFile(__DIR__ . '/../config/diconfig_worker.php', $this);
    }

    public function bootstrap(AmpApplication $application): void
    {
        $this->webBootstrap->bootstrap($application);

        $container = $application->getContainer();
        $routes = [
            [ServiceRequest\Ping::class, $container->get(\Flyokai\DataService\RequestHandler\PingHandler::class)],
            [ServiceRequest\EchoIterator::class, $container->get(\Flyokai\DataService\RequestHandler\EchoIteratorHandler::class)],
            [Request\IteratorContinue::class, $container->get(RequestHandler\IteratorContinueHandler::class)]
        ];

        $middlewares = [

        ];

        /** @var ServerRunnerConfig $serverRunnerConfig */
        $serverRunnerConfig = $container->get('dataServerRunner:config:default');

        /** @var LoggerInterface $logger */
        $logger = $container->get(LoggerInterface::class);

        /** @var ServerBuilder $serverBuilder */
        $serverBuilder = $container->get('dataServerBuilder:default');

        /** @var RouterBuilder $routerBuilder */
        $routerBuilder = $container->get('dataRouterBuilder:default');

        $this->setupDataServerBuilders($serverBuilder, $routerBuilder, $logger);

        foreach ($routes as $route) {
            $routerBuilder->addRoute(...$route);
        }

        foreach ($middlewares as $middleware) {
            $routerBuilder->addMiddleware(...$middleware);
        }

        $serverRunnerConfig->tune(
            routerBuilder: $routerBuilder,
            serverBuilder: $serverBuilder,
        );
    }

    private function setupDataServerBuilders(
        ServerBuilder $serverBuilder,
        RouterBuilder $routerBuilder,
        LoggerInterface $logger
    ): void
    {
        $serverBuilder->tune(
            logger: $logger,
            serverSocketFactory: Cluster::getServerSocketFactory(),
            clientFactory: new SocketClientFactory($logger)
        );
        $routerBuilder->tune(
            logger: $logger
        );
    }
}
