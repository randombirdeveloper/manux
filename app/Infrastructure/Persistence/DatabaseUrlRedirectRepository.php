<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Domain\Repositories\UrlRedirectRepositoryInterface;
use PDO;

final class DatabaseUrlRedirectRepository implements UrlRedirectRepositoryInterface
{
    private Connection|PDO|MemoryPdo|null $connection;

    public function __construct(PDO|MemoryPdo|Connection|null $pdoOrConnection = null)
    {
        if ($pdoOrConnection instanceof PDO || $pdoOrConnection instanceof MemoryPdo || $pdoOrConnection instanceof Connection) {
            $this->connection = $pdoOrConnection;
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->connection = app(Connection::class);
        } elseif (function_exists('app') && app()->has(PDO::class)) {
            $this->connection = app(PDO::class);
        } else {
            $this->connection = null;
        }
    }

    public function findBySourcePath(string $tenantId, string $sourcePath): ?array
    {
        if ($this->connection === null) {
            return null;
        }

        try {
            $row = (new QueryBuilder($this->connection))
                ->table('url_redirects')
                ->select('id', 'target_path', 'status_code')
                ->where('tenant_id', $tenantId)
                ->where('source_path', $sourcePath)
                ->first();

            return is_array($row) ? $row : null;
        } catch (\Throwable $e) {
            if (function_exists('app') && app()->has(\App\Logging\Logger::class)) {
                app(\App\Logging\Logger::class)->warning(__('errors.internal_error'), ['exception' => $e->getMessage()]);
            }
            return null;
        }
    }

    public function incrementHits(int $id): void
    {
        if ($this->connection === null || $id <= 0) {
            return;
        }

        try {
            (new QueryBuilder($this->connection))
                ->table('url_redirects')
                ->where('id', $id)
                ->increment('hits', 1, ['last_hit_at' => date('Y-m-d H:i:s')]);
        } catch (\Throwable $e) {
            if (function_exists('app') && app()->has(\App\Logging\Logger::class)) {
                app(\App\Logging\Logger::class)->warning(__('errors.internal_error'), ['exception' => $e->getMessage()]);
            }
        }
    }
}
