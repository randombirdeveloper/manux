<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Domain\Repositories\UrlRedirectRepositoryInterface;
use PDO;

final class DatabaseUrlRedirectRepository implements UrlRedirectRepositoryInterface
{
    private PDO|MemoryPdo|null $pdo;

    public function __construct(PDO|MemoryPdo|Connection|null $pdoOrConnection = null)
    {
        if ($pdoOrConnection instanceof PDO || $pdoOrConnection instanceof MemoryPdo) {
            $this->pdo = $pdoOrConnection;
        } elseif ($pdoOrConnection instanceof Connection) {
            $this->pdo = $pdoOrConnection->getPdo();
        } elseif (function_exists('app') && app()->has(PDO::class)) {
            $this->pdo = app(PDO::class);
        } else {
            $this->pdo = null;
        }
    }

    public function findBySourcePath(string $tenantId, string $sourcePath): ?array
    {
        if ($this->pdo === null) {
            return null;
        }

        try {
            $stmt = $this->pdo->prepare('SELECT id, target_path, status_code FROM url_redirects WHERE tenant_id = :tenant_id AND source_path = :source_path LIMIT 1');
            $stmt->execute(['tenant_id' => $tenantId, 'source_path' => $sourcePath]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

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
        if ($this->pdo === null || $id <= 0) {
            return;
        }

        try {
            $stmt = $this->pdo->prepare('UPDATE url_redirects SET hits = hits + 1, last_hit_at = CURRENT_TIMESTAMP WHERE id = :id');
            $stmt->execute(['id' => $id]);
        } catch (\Throwable $e) {
            if (function_exists('app') && app()->has(\App\Logging\Logger::class)) {
                app(\App\Logging\Logger::class)->warning(__('errors.internal_error'), ['exception' => $e->getMessage()]);
            }
        }
    }
}
