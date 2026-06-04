<?php

namespace Flyokai\DataService\Setup\Install\Init;

use Flyokai\ApplicationCore\Application\Config as AppConfig;
use Flyokai\ApplicationCore\Application\Config\ConfigPile as AppConfigPile;
use Flyokai\ApplicationCore\Setup\AbstractStep;
use Flyokai\ApplicationCore\Setup\Context;
use Flyokai\DataService\ConfigPath as MyConfigPath;
use Flyokai\DataService\Console\InputDefinition\SetupInstall\DataServer as MyInputDefinition;

class InitConfig extends AbstractStep
{
    /**
     * @param AppConfigPile $appConfig
     */
    public function __construct(
        protected AppConfig $appConfig
    )
    {
    }

    protected function _execute(Context $context): void
    {
        $input = $context->getInput();

        $configInputOptions = [
            MyInputDefinition::ADDRESS => MyConfigPath::DATA_SERVICE_ADDRESS,
        ];

        foreach ($configInputOptions as $optionName => $cfgPath) {
            $this->appConfig->set($cfgPath, (string)$input->getOption($optionName));
        }
    }
}
