<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use PDOException;

class ConnectionRetryHandler
{
    public static function executeWithRetry(callable $operation, int $maxRetries = 3, int $usleepMs = 50000): mixed
    {
        $attempts = 0;
        while (true) {
            try {
                return $operation();
            } catch (PDOException $e) {
                $attempts++;
                $isLocked = str_contains(strtolower($e->getMessage()), 'database is locked')
                    || str_contains(strtolower($e->getMessage()), 'sqlite_busy');

                if (!$isLocked || $attempts >= $maxRetries) {
                    throw $e;
                }

                usleep($usleepMs * $attempts);
            }
        }
    }
}

