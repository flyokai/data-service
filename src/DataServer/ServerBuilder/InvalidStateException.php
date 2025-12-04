<?php

namespace Flyokai\DataService\DataServer\ServerBuilder;

class InvalidStateException extends \Flyokai\Generic\Builder\InvalidStateException
{
    public static function builderClass(): string
    {
        return ServerBuilder::class;
    }
}
