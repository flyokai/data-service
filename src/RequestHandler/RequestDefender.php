<?php

namespace Flyokai\DataService\RequestHandler;

use Wtsergo\AmpChannelDispatcher\Request;

interface RequestDefender
{
    public function assertRequest(Request $request): void;
}
