<?php

namespace Flyokai\DataService\DataServer\ClientHandler;

use Amp\ByteStream\ReadableStream;
use Amp\ByteStream\WritableStream;
use Amp\Http\Server\Driver\Client;

interface ClientHandler
{
    public const DEFAULT_CONNECTION_TIMEOUT = 60;
    public const DEFAULT_STREAM_TIMEOUT = 15;

    public function handleClient(
        Client         $client,
        ReadableStream $readableStream,
        WritableStream $writableStream,
    ): void;

    public function stop(): void;

    public function onStop(\Closure $onStop): void;
}
