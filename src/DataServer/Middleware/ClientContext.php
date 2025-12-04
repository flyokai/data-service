<?php

namespace Flyokai\DataService\DataServer\Middleware;

use Flyokai\DataService\DataServer\ClientHandler\ClientContext as ClientHandlerContext;
use Wtsergo\AmpChannelDispatcher\Middleware;
use Wtsergo\AmpChannelDispatcher\Request;
use Wtsergo\AmpChannelDispatcher\RequestHandler;
use Wtsergo\AmpChannelDispatcher\Response;

class ClientContext implements Middleware
{
    public function __construct(
        private ClientHandlerContext &$clientContext,
    )
    {
    }

    public function handleRequest(Request $request, RequestHandler $requestHandler): Response
    {
        $request->setAttribute('clientContext', $this->clientContext);
        return $requestHandler->handleRequest($request);
    }


}
