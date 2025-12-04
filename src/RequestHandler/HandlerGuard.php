<?php

namespace Flyokai\DataService\RequestHandler;

use Wtsergo\AmpChannelDispatcher\RequestHandler;

interface HandlerGuard extends RequestHandler
{
    public function delegate(): RequestHandler;
    public function createDelegator(RequestHandler $delegate): static;
}
