<?php

namespace Flyokai\DataService\RequestDefender;

use Amp\Injector\Composition\Composition;
use Wtsergo\AmpChannelDispatcher\Request;
use Wtsergo\AmpChannelDispatcher\RequestHandler;

class EmptyDefender implements RequestDefender
{
    public function defend(RequestHandler $requestHandler, Request $request): void
    {
    }

}
