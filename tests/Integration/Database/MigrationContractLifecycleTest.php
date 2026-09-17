<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Database\Connection;
use App\Database\MigrationRunner;
use PDO;
use PHPUnit\Framework\TestCase;

final class MigrationContractLifecycleTest extends TestCase
{
    public function testFreshUpSecondUpRollbackAndReUpAreDeterministic(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($connection);

        $firstRun = $runner->runUp();
        $secondRun = $runner->runUp();
        $rolledBack = $runner->rollback();
        $thirdRun = $runner->runUp();

        self::assertNotEmpty($firstRun);
        self::assertSame([], $secondRun);
        self::assertSame(array_reverse($firstRun), $rolledBack);
        self::assertSame($firstRun, $thirdRun);
    }

    public function testConversationExpandContractPreservesLegacyAndCanonicalData(): void
    {
        $pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $create = \App\Core\FileLoader::load(dirname(__DIR__, 3) . '/database/migrations/017_create_conversation_messages_table.php');
        $expand = \App\Core\FileLoader::load(dirname(__DIR__, 3) . '/database/migrations/037_reconcile_conversation_messages_table.php');
        $contract = \App\Core\FileLoader::load(dirname(__DIR__, 3) . '/database/migrations/039_make_conversation_legacy_columns_nullable.php');

        $create->up($pdo);
        $pdo->exec("INSERT INTO conversation_messages (conversation_id, user_id, content, created_at) VALUES (9, 7, 'legacy-message', '2026-08-28 00:00:00')");
        $expand->up($pdo);
        $contract->up($pdo);
        $row = $pdo->query('SELECT user_id, content, sender_id, message, is_read FROM conversation_messages')->fetch(PDO::FETCH_ASSOC);

        self::assertSame('7', (string)$row['user_id']);
        self::assertSame('legacy-message', $row['content']);
        self::assertSame('7', (string)$row['sender_id']);
        self::assertSame('legacy-message', $row['message']);
        self::assertSame('0', (string)$row['is_read']);

        $contract->down($pdo);
        $expand->down($pdo);
        $legacy = $pdo->query('SELECT user_id, content FROM conversation_messages')->fetch(PDO::FETCH_ASSOC);

        self::assertSame('7', (string)$legacy['user_id']);
        self::assertSame('legacy-message', $legacy['content']);
    }

    public function testCanonicalIndexesExistAfterFreshMigration(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($connection))->runUp();
        $pdo = $connection->getPdo();
        $expected = [
            'idx_conv_msg_conv_created',
            'idx_audit_user_created',
            'idx_reports_status_created',
            'uq_pat_token_hash',
        ];

        foreach ($expected as $index) {
            $statement = $pdo->prepare("SELECT name FROM sqlite_master WHERE type = 'index' AND name = :name");
            $statement->execute(['name' => $index]);
            self::assertSame($index, $statement->fetchColumn());
        }
    }

    public function testSeedEntrypointDoesNotRunMigrations(): void
    {
        $contents = (string)file_get_contents(dirname(__DIR__, 3) . '/database/seed.php');

        self::assertStringNotContainsString('MigrationRunner', $contents);
        self::assertStringNotContainsString('runUp', $contents);
    }
}
