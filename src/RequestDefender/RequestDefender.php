<?php

namespace Flyokai\DataService\RequestDefender;

use Wtsergo\AmpChannelDispatcher\Request;
use Wtsergo\AmpChannelDispatcher\RequestHandler;

interface RequestDefender
{
    public function defend(RequestHandler $requestHandler, Request $request): void;
}
