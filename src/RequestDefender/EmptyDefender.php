<?php

namespace Flyokai\DataService\RequestDefender;

use Amp\Injector\Composition\Composition;
use Flyokai\AmpChannelDispatcher\Request;
use Flyokai\AmpChannelDispatcher\RequestHandler;

class EmptyDefender implements RequestDefender
{
    public function defend(RequestHandler $requestHandler, Request $request): void
    {
    }

}
