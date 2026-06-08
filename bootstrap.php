<?php

use Flyokai\DataService\Bootstrap\Bootstrap;
use Flyokai\Application\Bootstrap\Registry;

Registry::addModule(
    'flyokai/data-service',
    Bootstrap::class,
    ['flyokai/application']
);
