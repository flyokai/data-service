<?php

namespace Flyokai\DataService\RequestHandler;

use Flyokai\DataServiceMessage\Response\Pong as PongResponse;
use Wtsergo\AmpChannelDispatcher\Request;
use Wtsergo\AmpChannelDispatcher\RequestHandler;
use Wtsergo\AmpChannelDispatcher\Response;

class PingHandler implements RequestHandler
{
    public function handleRequest(Request $request): Response
    {
        return new PongResponse(requestId: $request->id());
    }
}
