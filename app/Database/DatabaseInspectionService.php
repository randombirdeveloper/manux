<?php

declare(strict_types=1);

namespace App\Database;

use App\Database\Dialects\DialectFactory;
use App\Database\Dialects\DialectInterface;
use PDO;
use Throwable;

final class DatabaseInspectionService
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? (function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : new Connection());
    }

    public function getConnection(): Connection
    {
        return $this->connection;
    }

    public function getPdo(): PDO|MemoryPdo
    {
        return $this->connection->getPdo();
    }

    public function getDialect(): DialectInterface
    {
        return DialectFactory::fromPdo($this->getPdo());
    }

    public function getDriver(): string
    {
        return $this->getDialect()->getDriverName();
    }

    public function isSqlite(): bool
    {
        return $this->getDialect()->isFallbackDriver();
    }

    public function getTableNames(): array
    {
        return $this->getDialect()->listTables($this->getPdo());
    }

    public function hasTable(string $table): bool
    {
        return in_array($table, $this->getTableNames(), true);
    }

    public function hasColumn(string $table, string $column): bool
    {
        if (!$this->hasTable($table)) {
            return false;
        }
        $cols = $this->getTableColumns($table);
        return isset($cols[$column]);
    }

    public function getTableColumns(string $table): array
    {
        $this->assertIdentifier($table);
        return $this->getDialect()->getTableColumns($this->getPdo(), $table);
    }

    public function getTableMetrics(): array
    {
        try {
            return $this->getDialect()->getTableMetrics($this->getPdo());
        } catch (Throwable $e) {
            error_log('[inspection.service] getTables failed: ' . $e->getMessage());
            return [];
        }
    }

    public function getDatabaseSizeFormatted(): string
    {
        try {
            $fallbackPath = (string)($_ENV['DB_SQLITE_DATABASE'] ?? ($_ENV['DB_DATABASE'] ?? ''));
            $size = $this->getDialect()->getDatabaseSizeBytes($this->getPdo(), $fallbackPath);
            return $this->formatBytes($size);
        } catch (Throwable $e) {
            error_log('[inspection.service] getDatabaseSizeFormatted failed: ' . $e->getMessage());
            return '0 B';
        }
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $val = (float)$bytes;
        while ($val >= 1024 && $i < count($units) - 1) {
            $val /= 1024;
            $i++;
        }
        return round($val, 2) . ' ' . $units[$i];
    }

    public function setForeignKeyChecks(bool $enabled): void
    {
        $this->getDialect()->setForeignKeyChecks($this->getPdo(), $enabled);
    }

    public function resetAutoIncrement(string $table, int $nextId): void
    {
        $this->assertIdentifier($table);
        $this->getDialect()->resetAutoIncrement($this->getPdo(), $table, $nextId);
    }

    private function assertIdentifier(string $identifier): void
    {
        if (preg_match('/^[a-zA-Z0-9_]+$/', $identifier) !== 1) {
            throw new \InvalidArgumentException('Invalid database identifier: ' . $identifier);
        }
    }
}
