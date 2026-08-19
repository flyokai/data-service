<?php

namespace Flyokai\DataService\Console\Input\SetupInstall;

use Flyokai\DataService\Console\InputDefinition\SetupInstall\DataServer as MyInputDefinition;
use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\Input\InputState;
use Symfony\Component\Console\Input\InputInterface;

/**
 * @implements Tuner<InputInterface>
 */
class Base implements Tuner
{
    /**
     * @param InputState $state
     * @return InputState
     */
    public function tune(State $state): InputState
    {
        $inputRequired = [
            MyInputDefinition::ADDRESS
        ];
        $state->getRequiredOptionHandler()->handleOptions($inputRequired);
        return $state;
    }
}
