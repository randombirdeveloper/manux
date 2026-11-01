<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Source;

use App\Database\Connection;
use App\Database\DatabaseInspectionService;
use App\Database\Query\QueryBuilder;
use App\Modules\Migration\Domain\Contract\SourceConnectionInterface;
use PDO;
use RuntimeException;

final class PdoSourceConnection implements SourceConnectionInterface
{
    private ?PDO $pdo;
    private string $tablePrefix;

    public function __construct(?PDO $pdo = null, string $tablePrefix = '')
    {
        if ($tablePrefix !== '' && !preg_match('/^[a-zA-Z0-9_]+$/', $tablePrefix)) {
            throw new RuntimeException('Invalid migration table prefix.');
        }
        $this->pdo = $pdo;
        $this->tablePrefix = $tablePrefix;
    }

    public static function createFromConfig(
        string $host,
        int $port,
        string $database,
        string $username,
        string $password,
        string $charset = 'utf8mb4',
        string $tablePrefix = '',
        bool $useTls = false,
        ?string $tlsCa = null
    ): self {
        if (!preg_match('/^[a-zA-Z0-9.\-_]+$/', $host)) {
            throw new RuntimeException('Invalid source database host.');
        }
        if (!preg_match('/^[a-zA-Z0-9_\-]+$/', $database)) {
            throw new RuntimeException('Invalid source database name.');
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $charset)) {
            throw new RuntimeException('Invalid source database charset.');
        }
        if ($tablePrefix !== '' && !preg_match('/^[a-zA-Z0-9_]+$/', $tablePrefix)) {
            throw new RuntimeException('Invalid migration table prefix.');
        }
        $dsn = "mysql:host={$host};port={$port};dbname={$database};charset={$charset}";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        ];

        if ($useTls && defined('PDO::MYSQL_ATTR_SSL_CA') && !empty($tlsCa) && file_exists($tlsCa)) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $tlsCa;
        }

        $pdo = new PDO($dsn, $username, $password, $options);
        return new self($pdo, $tablePrefix);
    }

    public static function createSqlite(string $dbPath, string $tablePrefix = ''): self
    {
        $pdo = new PDO("sqlite:{$dbPath}", null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        return new self($pdo, $tablePrefix);
    }

    public function query(string $sql, array $params = []): array
    {
        $this->assertReadOnly($sql);
        $stmt = $this->getPdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function fetchOne(string $sql, array $params = []): ?array
    {
        $this->assertReadOnly($sql);
        $stmt = $this->getPdo()->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($result) ? $result : null;
    }

    public function fetchValue(string $sql, array $params = []): mixed
    {
        $this->assertReadOnly($sql);
        $stmt = $this->getPdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    public function getTables(): array
    {
        $inspector = new DatabaseInspectionService(new Connection($this->getPdo()));
        return $inspector->getTableNames();
    }

    public function getTableColumns(string $tableName): array
    {
        $inspector = new DatabaseInspectionService(new Connection($this->getPdo()));
        return array_keys($inspector->getTableColumns($tableName));
    }

    public function getRowCount(string $tableName, ?string $where = null, array $params = []): int
    {
        if ($where === null || trim($where) === '') {
            return (new QueryBuilder(new Connection($this->getPdo())))
                ->table($tableName)
                ->count();
        }
        $sql = "SELECT COUNT(*) FROM " . $this->quoteIdentifier($tableName) . " WHERE {$where}";
        return (int)$this->fetchValue($sql, $params);
    }

    public function getSampleRows(string $tableName, int $limit = 5): array
    {
        $lim = max(1, min(100, $limit));
        return (new QueryBuilder(new Connection($this->getPdo())))
            ->table($tableName)
            ->limit($lim)
            ->get();
    }

    public function findColumnValue(string $tableName, string $keyColumn, string|int $keyValue, string $valueColumn): mixed
    {
        $row = (new QueryBuilder(new Connection($this->getPdo())))
            ->table($tableName)
            ->select([$valueColumn])
            ->where($keyColumn, '=', $keyValue)
            ->first();
        return is_array($row) ? ($row[$valueColumn] ?? null) : null;
    }

    public function readKeysetBatch(string $tableName, string $primaryKey, int $afterId, int $limit): array
    {
        $lim = max(1, $limit);
        return (new QueryBuilder(new Connection($this->getPdo())))
            ->table($tableName)
            ->where($primaryKey, '>', $afterId)
            ->orderBy($primaryKey, 'ASC')
            ->limit($lim)
            ->get();
    }

    public function getTablePrefix(): string
    {
        return $this->tablePrefix;
    }

    public function getPdo(): PDO
    {
        if ($this->pdo === null) {
            throw new RuntimeException('Database connection is not active.');
        }
        return $this->pdo;
    }

    public function disconnect(): void
    {
        $this->pdo = null;
    }

    private function assertReadOnly(string $sql): void
    {
        $trimmed = ltrim($sql);
        $firstWord = strtoupper((string)strtok($trimmed, " \t\n\r"));
        if (!in_array($firstWord, ['SELECT', 'SHOW', 'DESCRIBE', 'EXPLAIN', 'PRAGMA'], true)) {
            throw new RuntimeException('Write operations are strictly prohibited on migration source connection: ' . $firstWord);
        }
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }
}
