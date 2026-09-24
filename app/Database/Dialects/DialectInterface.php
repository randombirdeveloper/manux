<?php

declare(strict_types=1);

namespace App\Database\Dialects;

use DateTimeInterface;

interface DialectInterface
{
    public function getDriverName(): string;

    public function escapeIdentifier(string $identifier): string;

    public function formatBoolean(bool $value): string;

    public function formatDateTime(DateTimeInterface|string $value): string;

    public function upsertSql(string $table, array $columns, array $uniqueKeys, array $updateColumns): string;

    public function paginationSql(string $query, int $limit, int $offset): string;

    public function fullTextSearchSql(string $column, string $term): string;

    public function randomOrderSql(): string;

    public function supportsNamedLocks(): bool;

    public function acquireNamedLockSql(string $lockName, int $timeoutSeconds): string;

    public function releaseNamedLockSql(string $lockName): string;

    public function insertIgnoreSql(string $table, array $columns): string;

    public function forUpdateSql(): string;

    public function supportsForUpdate(): bool;

    public function supportsFullText(): bool;

    public function enableForeignKeysSql(): string;

    public function disableForeignKeysSql(): string;

    public function getTableColumnsSql(string $table): string;

    public function getIndexesSql(string $table): string;

    public function hasTableSql(string $table): string;

    public function autoIncrementTypeSql(): string;
}
