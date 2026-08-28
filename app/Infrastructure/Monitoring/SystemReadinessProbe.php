<?php

declare(strict_types=1);

namespace App\Infrastructure\Monitoring;

use App\Application\Contracts\ReadinessProbeInterface;
use App\Database\Connection;
use App\Search\SearchManager;
use Throwable;

final class SystemReadinessProbe implements ReadinessProbeInterface
{
    public function __construct(
        private readonly Connection $connection,
        private readonly SearchManager $searchManager
    ) {
    }

    public function checks(): array
    {
        return [
            'database' => $this->databaseIsReady(),
            'search' => $this->searchIsReady(),
            'storage' => is_writable(dirname(__DIR__, 3) . '/storage'),
        ];
    }

    private function databaseIsReady(): bool
    {
        try {
            $this->connection->getPdo()->query('SELECT 1');
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function searchIsReady(): bool
    {
        try {
            $this->searchManager->search('threads', 'ping');
            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
