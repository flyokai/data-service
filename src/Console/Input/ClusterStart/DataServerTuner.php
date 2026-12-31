<?php

namespace Flyokai\DataService\Console\Input\ClusterStart;

use Flyokai\DataService\Console\InputDefinition\ClusterStart\DataServerTuner as MyInputDefinition;
use Flyokai\Generic\State;
use Flyokai\SymfonyConsole\Input\InputOptionException;
use Flyokai\SymfonyConsole\Input\InputState;

class DataServerTuner
{
    /**
     * @param InputState $state
     * @return InputState
     */
    public function tune(State $state): InputState
    {
        $state = $this->tuneOptions($state);
        $state = $this->tuneArguments($state);

        return $state;
    }

    /**
     * @param InputState $state
     * @return InputState
     *
     * @throws InputOptionException
     */
    protected function tuneOptions(State $state): InputState
    {
        $inputRequired = [
            MyInputDefinition::ADDRESS,
        ];
        $state->getRequiredOptionHandler()->handleOptions($inputRequired);
        return $state;
    }

    /**
     * @param InputState $state
     * @return InputState
     */
    protected function tuneArguments(State $state): InputState
    {
        $requiredArguments = [
        ];
        $state->getRequiredArgumentHandler()->handleArguments($requiredArguments);
        return $state;
    }
}
