<?php

namespace Flyokai\DataService\Console\InputDefinition\WorkerStart;

use Flyokai\ApplicationCore\Application\Config as AppConfig;
use Flyokai\DataService\ConfigPath as MyConfigPath;
use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\InputDefinition\DefinitionState;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputOption;

/**
 * @implements Tuner<InputDefinition>
 */
class DataServerTuner implements Tuner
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
        $inputDefinition->addOption(new InputOption(
            name: self::ADDRESS,
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Data service address',
            default: $this->appConfig->get(MyConfigPath::DATA_SERVICE_ADDRESS),
        ));
        return $state;
    }
}
