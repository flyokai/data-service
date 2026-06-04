<?php

namespace Flyokai\DataService\Console\InputDefinition\SetupInstall;

use Flyokai\ApplicationCore\Application\Config as AppConfig;
use Flyokai\Application\Console\Helper\Validators;
use Flyokai\DataService\ConfigPath as MyConfigPath;
use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\InputDefinition\DefinitionState;
use Flyokai\SymfonyConsole\InputDefinition\FileOption;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputOption;

/**
 * @implements Tuner<InputDefinition>
 */
class DataServer implements Tuner
{
    public const ADDRESS = 'data-service-address';

    public function __construct(
        protected AppConfig $appConfig,
    )
    {
    }

    /**
     * @param DefinitionState $state
     * @return DefinitionState
     */
    public function tune(State $state): State
    {
        $inputDefinition = $state->get();
        $inputDefinition->addOption(new FileOption(
            name: self::ADDRESS,
            shortcut: null,
            mode: InputOption::VALUE_OPTIONAL,
            description: 'Data service address',
            default: false,
            backupValue: $this->appConfig->get(MyConfigPath::DATA_SERVICE_ADDRESS),
            questionAmplifiers: [
                'input' => [
                    'validator' => fn (string|null $_) => Validators::validateInternetAddress($_, true)
                ],
            ]
        ));
        return $state;
    }
}
