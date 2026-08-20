<?php

namespace Flyokai\DataService\RequestHandler;

use Flyokai\AmpChannelDispatcher\RequestHandler;

interface HandlerGuard extends RequestHandler
{
    public function delegate(): RequestHandler;
    public function createDelegator(RequestHandler $delegate): static;
}
