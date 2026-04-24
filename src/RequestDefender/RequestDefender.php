<?php

namespace Flyokai\DataService\RequestDefender;

use Flyokai\AmpChannelDispatcher\Request;
use Flyokai\AmpChannelDispatcher\RequestHandler;

interface RequestDefender
{
    public function defend(RequestHandler $requestHandler, Request $request): void;
}
