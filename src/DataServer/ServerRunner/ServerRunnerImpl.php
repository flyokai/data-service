<?php

namespace Flyokai\DataService\DataServer\ServerRunner;

use Flyokai\DataService\DataServer\DataServer;
use Flyokai\DataService\DataServer\DataServerStatus;
use Flyokai\AmpChannelDispatcher\RequestHandler;

class ServerRunnerImpl implements ServerRunner
{
    private DataServer $server;
    private RequestHandler $router;

    private ServerRunnerStatus $status = ServerRunnerStatus::None;

    public function __construct(
        private Config $config = new Config
    ) {
    }

    public function start(): void {
        if (!in_array($this->status, [ServerRunnerStatus::None, ServerRunnerStatus::Stopped])) {
            throw new RuntimeException('Data server already started or not yet stopped');
        }

        $this->assertConfig();

        $this->status = ServerRunnerStatus::Starting;

        $serverBuilder = $this->config->getState()->getServerBuilder();
        $routerBuilder = $this->config->getState()->getRouterBuilder();

        $this->server = $serverBuilder->build();
        $routerBuilder->tune(dataServer: $this->server);
        $this->router = $routerBuilder->build();

        foreach ($this->onStart as $onStart) {
            $this->server->onStart($onStart);
        }

        foreach ($this->onStop as $onStop) {
            $this->server->onStop($onStop);
        }

        $this->server->start($this->router, $serverBuilder->getErrorHandler());

        $this->status = ServerRunnerStatus::Started;
    }

    public function restart(): void
    {
        $this->stop();
        $this->start();
    }

    public function stop(): void
    {
        if ($this->status != ServerRunnerStatus::Started) {
            throw new RuntimeException('Data server is not started or stopped');
        }
        $this->status = ServerRunnerStatus::Stopping;
        $this->server->stop();
        $this->status = ServerRunnerStatus::Stopped;
    }

    /**
     * @var \Closure[]
     */
    private $onStart = [];
    public function onStart(\Closure $onStart, string $key): void
    {
        $this->onStart[$key] = $onStart;
    }

    /**
     * @var \Closure[]
     */
    private $onStop = [];
    public function onStop(\Closure $onStop, string $key): void
    {
        $this->onStop[$key] = $onStop;
    }

    public function getStatus(): ServerRunnerStatus
    {
        return $this->status;
    }

    public function getServerStatus(): DataServerStatus
    {
        if ($this->status == ServerRunnerStatus::None) {
            throw new RuntimeException('Data server is not started');
        }
        return $this->server->getStatus();
    }

    private function assertConfig(): void
    {
        $requiredParams = [
            'routerBuilder', 'serverBuilder'
        ];
        $configState = $this->config->getState();
        foreach ($requiredParams as $param) {
            if (!$configState->{$param}) {
                throw InvalidStateException::fromParameter($param);
            }
        }
    }

    public function tuneConfig(mixed ...$args): self
    {
        if ($this->status != ServerRunnerStatus::None) {
            throw new RuntimeException('Cannot tune config: data server runner already started');
        }
        $this->config->tune(...$args);
        return $this;
    }
}
