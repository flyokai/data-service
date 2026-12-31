<?php

namespace Flyokai\DataService\Helper;

use Flyokai\DataService\DataServer\ClientHandler\ClientContext;

trait WithClientContextTrait
{
    private \WeakReference $clientContext;

    public function withClientContext(ClientContext $clientContext): static
    {
        $clone = clone $this;
        $clone->clientContext = \WeakReference::create($clientContext);
        return $clone;
    }

    public function clientContext(): ClientContext
    {
        return $this->clientContext?->get()
            ?? throw new \RuntimeException('Client context is not set or gone.');
    }
}
