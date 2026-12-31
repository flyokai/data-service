<?php

namespace Flyokai\DataService\DataServer\ServerRunner;

class InvalidStateException extends \Flyokai\Generic\Builder\InvalidStateException
{
    public static function builderClass(): string
    {
        return ServerRunner::class;
    }
}
