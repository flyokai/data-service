<?php

namespace Flyokai\DataService\DataServer\Middleware;

use Flyokai\DataService\DataServer\ClientHandler\ClientContext as ClientHandlerContext;
use Flyokai\AmpChannelDispatcher\Middleware;
use Flyokai\AmpChannelDispatcher\Request;
use Flyokai\AmpChannelDispatcher\RequestHandler;
use Flyokai\AmpChannelDispatcher\Response;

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
