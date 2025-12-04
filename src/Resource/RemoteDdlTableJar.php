<?php

namespace Flyokai\DataService\Resource;

use Flyokai\DataMate\Dto\DdlTableJar;
use Flyokai\DataService\DataServer\ClientHandler\ClientContext;

interface RemoteDdlTableJar
{
    /**
     * @param \Flyokai\ServiceData\TableName[] $tables
     */
    public function get(array $tables): DdlTableJar;

    public function withClientContext(ClientContext $clientContext): static;
}
