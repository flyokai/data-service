<?php

namespace Flyokai\DataService\DataServer\ClientHandler;

use Amp\Sync\PriorityQueue;
use Revolt\EventLoop;
use function Amp\async;
use function Amp\weakClosure;

class TimeoutQueue
{
    private readonly PriorityQueue $priorityQueue;

    private readonly \WeakMap $streamNames;

    private readonly string $callbackId;

    private int $now;

    /** @var array<string, array{ClientContext, int, \Closure(ClientContext, int):void}> */
    private array $callbacks = [];

    public function __construct()
    {
        $this->priorityQueue = new PriorityQueue();
        $this->streamNames = new \WeakMap();
        $this->now = \time();

        $this->callbackId = EventLoop::unreference(
            EventLoop::repeat(1, weakClosure(function (): void {
                $this->now = \time();

                while ($id = $this->priorityQueue->extract($this->now)) {
                    // Upstream (amphp/http-server Driver\Internal\TimeoutQueue) asserts here and
                    // then indexes straight into $callbacks. With assertions off that reads an
                    // undefined key and calls async(null, ...), whose TypeError is swallowed by
                    // ignore(). Skip instead: the entry is cleaned up by remove() once onTimeout
                    // has closed the client.
                    if (!isset($this->callbacks[$id])) {
                        continue;
                    }

                    // Client is either idle or taking too long to send request, so simply close the connection.
                    [$clientContext, $streamId, $onTimeout] = $this->callbacks[$id];

                    async($onTimeout, $clientContext, $streamId)->ignore();
                }
            }))
        );
    }

    public function __destruct()
    {
        EventLoop::cancel($this->callbackId);
    }

    /**
     * Insert a client and stream pair. The given closure is invoked when the timeout elapses.
     *
     * @param \Closure(ClientContext, int):void $onTimeout
     */
    public function insert(ClientContext $clientContext, int $streamId, \Closure $onTimeout, int $timeout): void
    {
        $cacheId = $this->makeId($clientContext, $streamId);
        \assert(!isset($this->callbacks[$cacheId]));

        $this->callbacks[$cacheId] = [$clientContext, $streamId, $onTimeout];
        $this->priorityQueue->insert($cacheId, $this->now + $timeout);
    }

    private function makeId(ClientContext $clientContext, int $streamId): string
    {
        /** @psalm-suppress InaccessibleProperty $streamNames is a WeakMap */
        $streamMap = $this->streamNames[$clientContext] ??= new \ArrayObject();
        return $streamMap[$streamId] ??= $clientContext->getId() . ':' . $streamId;
    }

    /**
     * Update the timeout for the associated client and stream ID.
     */
    public function update(ClientContext $clientContext, int $streamId, int $timeout): void
    {
        $cacheId = $this->makeId($clientContext, $streamId);
        \assert(isset($this->callbacks[$cacheId], $this->streamNames[$clientContext][$streamId]));

        $this->priorityQueue->insert($cacheId, $this->now + $timeout);
    }

    public function suspend(ClientContext $client, int $streamId): void
    {
        $cacheId = $this->makeId($client, $streamId);
        \assert(isset($this->callbacks[$cacheId], $this->streamNames[$client][$streamId]));

        $this->priorityQueue->remove($cacheId);
    }

    /**
     * Remove the given stream ID.
     */
    public function remove(ClientContext $client, int $streamId): void
    {
        $cacheId = $this->makeId($client, $streamId);

        $this->priorityQueue->remove($cacheId);
        unset($this->callbacks[$cacheId], $this->streamNames[$client][$streamId]);
    }
}
