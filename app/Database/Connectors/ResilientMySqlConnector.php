<?php

namespace App\Database\Connectors;

use Illuminate\Database\Connectors\MySqlConnector;

/**
 * MySQL connector that waits briefly and retries transient 1040/1203 connection-limit errors.
 */
class ResilientMySqlConnector extends MySqlConnector
{
    use RetriesBusyConnections;
}

