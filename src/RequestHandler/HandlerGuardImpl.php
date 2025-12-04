<?php

namespace Flyokai\DataService\RequestHandler;

use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use Wtsergo\AmpChannelDispatcher\Request;
use Wtsergo\AmpChannelDispatcher\RequestHandler;
use Wtsergo\AmpChannelDispatcher\Response;
use Flyokai\DataService\RequestDefender\RequestDefender;

class HandlerGuardImpl implements HandlerGuard
{
    public function __construct(
        #[ServiceParameter] private RequestDefender $defender,
    )
    {
    }

    public function createDelegator(RequestHandler $delegate): static
    {
        $clone = clone $this;
        $clone->delegate = $delegate;
        return $clone;
    }

    private RequestHandler $delegate;

    public function delegate(): RequestHandler
    {
        return $this->delegate ?? throw new \RuntimeException('Delegate handler not setup');
    }

    public function handleRequest(Request $request): Response
    {
        $this->defender->defend($this->delegate(), $request);
        return $this->delegate()->handleRequest($request);
    }

}
