<?php

namespace Flyokai\DataService\DataServer\RouterBuilder;

class InvalidStateException extends \Flyokai\Generic\Builder\InvalidStateException
{
    public static function builderClass(): string
    {
        return RouterBuilder::class;
    }
}
