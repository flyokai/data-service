<?php

/** @var \Flyokai\Application\Bootstrap\RootBootstrap $rootBootstrap */
/** @var \Flyokai\Application\Bootstrap\ModuleBootstrap $moduleBootstrap */

use Flyokai\DataService\Console\Execution\WorkerStart\DataServerStart as WorkerStartExecutionDataServer;
use Flyokai\DataService\Console\Input\WorkerStart\DataServerTuner as WorkerStartInputDataServerTuner;
use Flyokai\DataService\Console\InputDefinition\WorkerStart\DataServerTuner as WorkerStartDefinitionDataServerTuner;
use Flyokai\DataService\RequestHandler as MyRequestHandler;
use Flyokai\DataService\RequestDefender;
use Flyokai\DataService\DataServer\RouterBuilder\RouterBuilderImpl;
use Flyokai\DataService\DataServer\ServerBuilder\ServerBuilderImpl;
use Flyokai\DataService\DataServer\ServerRunner\Config as ServerRunnerConfig;
use Flyokai\DataService\DataServer\ServerRunner\ServerRunnerImpl;
use Flyokai\AmpChannelDispatcher\RequestHandler;
use function Amp\Injector\{object, singleton};
use function Amp\Injector\{compositionItem};

$diConfig = $rootBootstrap->getDiConfig();

$service = $diConfig->getService(...);
$definition = $diConfig->getDefinition(...);

$diConfig
    ->addService('dataServerRunner:default', singleton(object(ServerRunnerImpl::class), true))
    ->addService('dataServerRunner:config:default', singleton(object(ServerRunnerConfig::class)))
    ->addService('dataServerBuilder:default', singleton(object(ServerBuilderImpl::class)))
    ->addService('dataRouterBuilder:default', singleton(object(RouterBuilderImpl::class)))
    ->addService(
        MyRequestHandler\HandlerGuardImpl::class,
        singleton(object(MyRequestHandler\HandlerGuardImpl::class))
    )
    ->addService(
        RequestDefender\CompositionDefender::class,
        singleton(object(RequestDefender\CompositionDefender::class))
    )
;

return [
    'aliases' => [
        MyRequestHandler\HandlerGuard::class => MyRequestHandler\HandlerGuardImpl::class,
        RequestDefender\RequestDefender::class => RequestDefender\CompositionDefender::class,
    ],

    'arguments' => [
        'command:worker-start:definition:tuner' => [
            'items' => [
                'dataServer' => compositionItem(object(WorkerStartDefinitionDataServerTuner::class)),
            ]
        ],
        'command:worker-start:input:tuner' => [
            'items' => [
                'dataServer' => compositionItem(object(WorkerStartInputDataServerTuner::class)),
            ]
        ],
        'command:worker-start:execution' => [
            'items' => [
                'dataServer' => compositionItem(object(
                    WorkerStartExecutionDataServer::class),
                    before: ['messageProcessor']
                ),
            ]
        ],
        RequestDefender\CompositionDefender::class => [
            'items' => [
                'emptyDefender' => object(RequestDefender\EmptyDefender::class),
            ]
        ]
    ],

    'definitions' => [
        MyRequestHandler\PingHandler::class => object(MyRequestHandler\PingHandler::class),
        MyRequestHandler\EchoIteratorHandler::class => object(MyRequestHandler\EchoIteratorHandler::class),
        RequestHandler\IteratorContinueHandler::class => object(RequestHandler\IteratorContinueHandler::class),
    ],

    'runtimeDefinitions' => [
    ]
];
