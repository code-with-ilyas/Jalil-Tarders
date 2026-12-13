<?php

namespace App\Database\Connectors;

use Throwable;

/**
 * Retries initial PDO connection establishment with a brief backoff when MySQL
 * reports temporary connection saturation (1040 Too many connections / 1203 max_user_connections).
 */
trait RetriesBusyConnections
{
    /**
     * Delays in microseconds before each retry (~1.05s max total wait).
     *
     * @var array<int, int>
     */
    protected array $busyRetryDelaysUs = [150000, 300000, 600000];

    protected function createPdoConnection($dsn, $username, #[\SensitiveParameter] $password, $options)
    {
        $attempt = 0;

        while (true) {
            try {
                return parent::createPdoConnection($dsn, $username, $password, $options);
            } catch (Throwable $e) {
                if (! static::isTooManyConnectionsException($e) || ! isset($this->busyRetryDelaysUs[$attempt])) {
                    throw $e;
                }

                usleep($this->busyRetryDelaysUs[$attempt]);
                $attempt++;
            }
        }
    }

    public static function isTooManyConnectionsException(Throwable $e): bool
    {
        $current = $e;

        while ($current !== null) {
            $code = (string) $current->getCode();
            $message = strtolower($current->getMessage());

            if (
                in_array($code, ['1040', '1203'], true)
                || str_contains($message, '[1040]')
                || str_contains($message, '[1203]')
                || str_contains($message, 'too many connections')
                || str_contains($message, 'max_user_connections')
            ) {
                return true;
            }

            $current = $current->getPrevious();
        }

        return false;
    }
}

