<?php

namespace Flyokai\DataService\RequestHandler;

use Flyokai\AmpChannelDispatcher\Request;

interface RequestDefender
{
    public function assertRequest(Request $request): void;
}
