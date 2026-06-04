<?php

/** @var \Flyokai\Application\Bootstrap\RootBootstrap $rootBootstrap */
/** @var \Flyokai\Application\Bootstrap\ModuleBootstrap $moduleBootstrap */

use Flyokai\ApplicationCore\Setup\StepContainer;
use Amp\Injector\Composition\CompositionOrdered;
use function Amp\Injector\{arguments, compositionFactory, definitions, names, object, singleton, value, compositionItem};
use Flyokai\DataService\Console\InputDefinition\SetupInstall\DataServer as MyInstallBaseDefinitionTuner;
use Flyokai\DataService\Console\Input\SetupInstall\Base as MyInstallBaseInputTuner;
use Flyokai\DataService\Setup\Install\Init\InitConfig as MyInstallInitConfig;

$currentPackage = $rootBootstrap->currentPackage();

$diConfig = $rootBootstrap->getDiConfig();

$service = $diConfig->getService(...);
$definition = $diConfig->getDefinition(...);

return [
    'aliases' => [
    ],

    'arguments' => [
        'command:install:definition:tuner' => [
            'items' => [
                'dataServiceBase' => compositionItem(object(MyInstallBaseDefinitionTuner::class)),
            ]
        ],
        'command:install:input:tuner' => [
            'items' => [
                'dataServiceBase' => compositionItem(object(MyInstallBaseInputTuner::class)),
            ]
        ],
        'install:init' => [
            'steps' => [
                'dataServiceInitConfig' => compositionItem(
                    object(MyInstallInitConfig::class),
                    after: ['initConfig']
                ),
            ]
        ],
        /*"upgrade:db:$currentPackage" => [
            'steps' => [
            ]
        ]*/
    ],

    'definitions' => [
    ],

    'runtimeDefinitions' => [
    ]
];
