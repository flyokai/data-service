<?php

namespace Flyokai\DataService\RequestHandler;

use Flyokai\ServiceData\Response\Pong as PongResponse;
use Flyokai\AmpChannelDispatcher\Request;
use Flyokai\AmpChannelDispatcher\RequestHandler;
use Flyokai\AmpChannelDispatcher\Response;

class PingHandler implements RequestHandler
{
    public function handleRequest(Request $request): Response
    {
        return new PongResponse(requestId: $request->id());
    }
}
