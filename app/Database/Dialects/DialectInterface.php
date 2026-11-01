<?php

declare(strict_types=1);

namespace App\Database\Dialects;

use App\Domain\Enums\DatabaseDriver;
use DateTimeInterface;

interface DialectInterface
{
    public function getDriver(): DatabaseDriver;

    public function getDriverName(): string;

    public function isFallbackDriver(): bool;

    public function escapeIdentifier(string $identifier): string;

    public function formatBoolean(bool $value): string;

    public function formatDateTime(DateTimeInterface|string $value): string;

    public function upsertSql(string $table, array $columns, array $uniqueKeys, array $updateColumns): string;

    public function compileUpsertMutationSql(string $escapedTable, array $escapedColumns, array $placeholders, array $uniqueKeys, array $updateColumns): string;

    public function paginationSql(string $query, int $limit, int $offset): string;

    public function fullTextSearchSql(string $column, string $term): string;

    public function randomOrderSql(): string;

    public function supportsNamedLocks(): bool;

    public function acquireNamedLockSql(string $lockName, int $timeoutSeconds): string;

    public function releaseNamedLockSql(string $lockName): string;

    public function insertIgnoreVerb(): string;

    public function insertIgnoreSql(string $table, array $columns): string;

    public function forUpdateSql(): string;

    public function lockClauseSql(?string $lockMode): string;

    public function supportsForUpdate(): bool;

    public function supportsFullText(): bool;

    public function enableForeignKeysSql(): string;

    public function disableForeignKeysSql(): string;

    public function setForeignKeyChecks(object $pdo, bool $enabled): void;

    public function getTableColumnsSql(string $table): string;

    public function getIndexesSql(string $table): string;

    public function hasTableSql(string $table): string;

    public function autoIncrementTypeSql(): string;

    public function autoIncrementPrimaryKeySql(): string;

    public function tableOptionsSql(): string;

    public function compileCreateMigrationsTableSql(): string;

    public function normalizeMigrationQuery(string $query): string;

    public function executeMigrationStatement(object $pdo, string $statement): int|false;

    public function hasTable(object $pdo, string $table): bool;

    public function hasColumn(object $pdo, string $table, string $column): bool;

    public function hasIndex(object $pdo, string $table, string $index): bool;

    public function addFullTextIndex(object $pdo, string $table, string $index, array $escapedColumns): void;

    public function dropIndex(object $pdo, string $table, string $index): void;

    public function listTables(object $pdo): array;

    public function getTableColumns(object $pdo, string $table): array;

    public function getTableMetrics(object $pdo): array;

    public function getDatabaseSizeBytes(object $pdo, string $fallbackFilePath = ''): int;

    public function resetAutoIncrement(object $pdo, string $table, int $nextId): void;

    public function optimizeDatabase(object $pdo): void;

    public function exportDatabaseSql(object $pdo): string;
}
