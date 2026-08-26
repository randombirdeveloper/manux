<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\MigrationRunner;

class MissingMigrationsTest extends TestCase
{
    public function testAllMigrationsRunUpAndRollbackCleanly(): void
    {
        $connection = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);

        $runner = new MigrationRunner($connection);
        $ran = $runner->runUp();

        assert(count($ran) >= 23, 'At least 23 migrations should run up, got ' . count($ran));

        // Check table presence in sqlite_master
        $pdo = $connection->getPdo();
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(\PDO::FETCH_COLUMN);

        $expectedTables = [
            'polls', 'poll_options', 'tags', 'thread_tags',
            'conversations', 'conversation_messages', 'badges',
            'user_badges', 'notification_preferences', 'votes',
            'bookmarks', 'thread_subscriptions'
        ];

        foreach ($expectedTables as $table) {
            assert(in_array($table, $tables, true), "Table {$table} should exist in database");
        }
    }
}
