<?php

namespace App\Database\Connectors;

use Illuminate\Database\Connectors\MariaDbConnector;

/**
 * MariaDB connector that waits briefly and retries transient 1040/1203 connection-limit errors.
 */
class ResilientMariaDbConnector extends MariaDbConnector
{
    use RetriesBusyConnections;
}

