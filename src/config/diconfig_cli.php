<?php

/** @var \Flyokai\Application\Bootstrap\RootBootstrap $rootBootstrap */
/** @var \Flyokai\Application\Bootstrap\ModuleBootstrap $moduleBootstrap */

use function Amp\Injector\{arguments, definitions, names, object, singleton, value};
use function Amp\Injector\{injectableFactory, compositionFactory, compositionItem};
use Flyokai\DataService\Console\InputDefinition\ClusterStart\DataServerTuner as ClusterStartDefinitionEltDataTuner;
use Flyokai\DataService\Console\Input\ClusterStart\DataServerTuner as ClusterStartInputEltDataTuner;
use Flyokai\DataService\Console\Execution\ClusterStart\DataServer as ClusterStartExecutionEltData;

$diConfig = $rootBootstrap->getDiConfig();

$service = $diConfig->getService(...);
$definition = $diConfig->getDefinition(...);

$diConfig
;

return [
    'aliases' => [
    ],

    'arguments' => [
    ],

    'definitions' => [
    ],

    'runtimeDefinitions' => [
    ]
];
