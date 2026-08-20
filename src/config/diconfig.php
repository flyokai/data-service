<?php

/** @var \Flyokai\Application\Bootstrap\RootBootstrap $rootBootstrap */
/** @var \Flyokai\Application\Bootstrap\ModuleBootstrap $moduleBootstrap */

use Amp\Injector\Definitions;
use Amp\Injector\Weaver\RuntimeTypeWeaver;
use Flyokai\DataService\DataServer\ClientHandler\ClientHandler;
use Flyokai\DataService\DataServer\ClientHandler\ClientHandlerImpl;
use Flyokai\DataService\DataServer\DataServer;
use Flyokai\DataService\DataServer\SocketDataServer;
use Flyokai\DataService\DataServer\ServerBuilder\ServerBuilder;
use Flyokai\DataService\DataServer\ServerBuilder\ServerBuilderImpl;
use Flyokai\DataService\Resource\RemoteDdlTableJar;
use Flyokai\DataService\Resource\RemoteDdlTableJarImpl;
use function Amp\Injector\{arguments, compositionFactory, names, object, singleton};

$diConfig = $rootBootstrap->getDiConfig();

$diConfig
    ->addService(RemoteDdlTableJarImpl::class, singleton(object(RemoteDdlTableJarImpl::class)))
;

return [
    'aliases' => [
        RemoteDdlTableJar::class => RemoteDdlTableJarImpl::class,
        ClientHandler::class => ClientHandlerImpl::class,
        DataServer::class => SocketDataServer::class,
        ServerBuilder::class => ServerBuilderImpl::class,
    ],

    'arguments' => [
    ],

    'definitions' => [
    ],

    'runtimeDefinitions' => [
    ]
];
