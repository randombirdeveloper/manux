<?php

declare(strict_types=1);

namespace App\Console\Commands\SqliteImport;

use App\Database\Connection;
use App\Database\DatabaseInspectionService;
use App\Database\Query\QueryBuilder;

final class SqliteTableMigrator
{
    public const DEPENDENCY_ORDER = [
        'tenants',
        'roles',
        'permissions',
        'role_permissions',
        'users',
        'user_profiles',
        'user_preferences',
        'user_security_sessions',
        'user_devices',
        'categories',
        'tags',
        'badges',
        'user_badges',
        'threads',
        'thread_tags',
        'thread_subscriptions',
        'posts',
        'post_attachments',
        'post_revisions',
        'reactions',
        'votes',
        'conversations',
        'conversation_participants',
        'conversation_messages',
        'notifications',
        'activity_logs',
        'audit_logs',
        'daily_quests',
        'reputation_shop_items',
        'user_purchased_items',
        'user_quest_progress',
        'failed_jobs',
    ];

    public function migrate(
        array $tablesToMigrate,
        array $previewData,
        Connection $sourceConnection,
        Connection $targetConnection,
        DatabaseInspectionService $targetInspection,
        int $chunkSize = 500,
        ?callable $onTableMigrated = null
    ): array {
        $migratedCounts = [];

        foreach ($tablesToMigrate as $table) {
            $count = $previewData[$table]['count'];
            if ($count === 0) {
                $migratedCounts[$table] = 0;
                continue;
            }

            $targetColNames = array_keys($targetInspection->getTableColumns($table));
            $offset = 0;
            $importedRows = 0;

            while ($offset < $count) {
                $rows = (new QueryBuilder($sourceConnection))->table($table)->limit($chunkSize)->offset($offset)->get();
                if (empty($rows)) {
                    break;
                }

                $batch = [];
                foreach ($rows as $row) {
                    $cleanRow = [];
                    foreach ($row as $k => $v) {
                        if (in_array((string)$k, $targetColNames, true)) {
                            $cleanRow[(string)$k] = $v;
                        }
                    }
                    $batch[] = $cleanRow;
                }

                (new QueryBuilder($targetConnection))->table($table)->batchInsert($batch);
                $importedRows += count($batch);
                $offset += $chunkSize;
            }

            $migratedCounts[$table] = $importedRows;

            if (in_array('id', $targetColNames, true)) {
                $maxId = (new QueryBuilder($targetConnection))->table($table)->max('id');
                if ($maxId !== null && (int)$maxId > 0) {
                    $nextId = (int)$maxId + 1;
                    $targetInspection->resetAutoIncrement($table, $nextId);
                }
            }

            if ($onTableMigrated !== null) {
                $onTableMigrated($table, $importedRows, $count);
            }
        }

        return $migratedCounts;
    }
}
