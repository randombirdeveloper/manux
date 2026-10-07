<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\ValueObject;

final class MigrationSourceConfig
{
    public function __construct(
        public readonly string $platform,
        public readonly string $connectionType = 'direct_db',
        public readonly string $host = '127.0.0.1',
        public readonly int $port = 3306,
        public readonly string $database = '',
        public readonly string $username = '',
        public readonly string $password = '',
        public readonly string $charset = 'utf8mb4',
        public readonly string $tablePrefix = '',
        public readonly bool $useTls = false,
        public readonly ?string $tlsCa = null,
        public readonly ?string $sqlDumpPath = null,
        public readonly ?string $archivePath = null
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            (string)($data['platform'] ?? 'mybb'),
            (string)($data['connection_type'] ?? $data['connectionType'] ?? 'direct_db'),
            (string)($data['host'] ?? '127.0.0.1'),
            (int)($data['port'] ?? 3306),
            (string)($data['database'] ?? ''),
            (string)($data['username'] ?? ''),
            (string)($data['password'] ?? ''),
            (string)($data['charset'] ?? 'utf8mb4'),
            (string)($data['table_prefix'] ?? $data['tablePrefix'] ?? ''),
            (bool)($data['use_tls'] ?? $data['useTls'] ?? false),
            isset($data['tls_ca']) ? (string)$data['tls_ca'] : (isset($data['tlsCa']) ? (string)$data['tlsCa'] : null),
            isset($data['sql_dump_path']) ? (string)$data['sql_dump_path'] : (isset($data['sqlDumpPath']) ? (string)$data['sqlDumpPath'] : null),
            isset($data['archive_path']) ? (string)$data['archive_path'] : (isset($data['archivePath']) ? (string)$data['archivePath'] : null)
        );
    }

    public function toArray(bool $includeSecrets = false): array
    {
        return [
            'platform' => $this->platform,
            'connection_type' => $this->connectionType,
            'host' => $this->host,
            'port' => $this->port,
            'database' => $this->database,
            'username' => $this->username,
            'password' => $includeSecrets ? $this->password : '********',
            'charset' => $this->charset,
            'table_prefix' => $this->tablePrefix,
            'use_tls' => $this->useTls,
            'sql_dump_path' => $this->sqlDumpPath,
            'archive_path' => $this->archivePath,
        ];
    }
}
