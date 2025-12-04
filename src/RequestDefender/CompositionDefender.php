<?php

namespace Flyokai\DataService\RequestDefender;

use Amp\Injector\Composition\Composition;
use Flyokai\AmpChannelDispatcher\Request;
use Flyokai\AmpChannelDispatcher\RequestHandler;

class CompositionDefender implements RequestDefender
{
    /**
     * @param Composition<string, RequestDefender> $items
     */
    public function __construct(
        private Composition $items,
    )
    {
    }

    public function defend(RequestHandler $requestHandler, Request $request): void
    {
        foreach ($this->items as $item) {
            $item->defend($requestHandler, $request);
        }
    }

}
