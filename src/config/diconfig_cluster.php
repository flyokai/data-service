<?php

/** @var \Flyokai\Application\Bootstrap\RootBootstrap $rootBootstrap */
/** @var \Flyokai\Application\Bootstrap\ModuleBootstrap $moduleBootstrap */

use function Amp\Injector\{arguments, definitions, names, object, singleton, value};
use function Amp\Injector\{injectableFactory, compositionFactory, compositionItem};
use Flyokai\DataService\Console\InputDefinition\ClusterStart\DataServerTuner as StartDefinitionEltDataTuner;
use Flyokai\DataService\Console\Input\ClusterStart\DataServerTuner as StartInputEltDataTuner;
use Flyokai\DataService\Console\Execution\ClusterStart\DataServer as StartExecutionEltData;

$diConfig = $rootBootstrap->getDiConfig();

$service = $diConfig->getService(...);
$definition = $diConfig->getDefinition(...);

$diConfig
;

return [
    'aliases' => [
    ],

    'arguments' => [
        'command:start:definition:tuner' => [
            'items' => [
                'dataServer' => compositionItem(object(StartDefinitionEltDataTuner::class)),
            ]
        ],
        'command:start:input:tuner' => [
            'items' => [
                'dataServer' => compositionItem(object(StartInputEltDataTuner::class)),
            ]
        ],
        'command:start:execution' => [
            'items' => [
                'dataServer' => compositionItem(
                    object(StartExecutionEltData::class),
                    before: ['initWatcher'],
                    after: ['base'],
                ),
            ]
        ],
    ],

    'definitions' => [
    ],

    'runtimeDefinitions' => [
    ]
];
