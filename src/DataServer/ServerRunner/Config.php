<?php

namespace Flyokai\DataService\DataServer\ServerRunner;

class Config
{
    public function __construct(
        private ConfigState $state = new ConfigState
    ) {
    }

    public function getState(): ConfigState
    {
        return $this->state;
    }

    public function tune(mixed ...$args): void
    {
        $this->state = $this->state->cloneWith(...$args);
    }
}
