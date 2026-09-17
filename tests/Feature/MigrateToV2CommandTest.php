<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Console\Commands\MigrateToV2Command;
use App\Database\Connection;
use App\I18n\Translator;
use PDO;
use PHPUnit\Framework\TestCase;

final class MigrateToV2CommandTest extends TestCase
{
    public function testDryRunDoesNotModifyDatabase(): void
    {
        $connection = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $pdo = $connection->getPdo();

        $pdo->exec("CREATE TABLE settings (key VARCHAR(191) PRIMARY KEY, value TEXT)");
        $pdo->exec("INSERT INTO settings (key, value) VALUES ('disabled_plugins', '[\"legacy_plugin\"]')");
        $pdo->exec("CREATE TABLE page_layouts (id INTEGER PRIMARY KEY AUTOINCREMENT, layout_data TEXT)");
        $pdo->exec("INSERT INTO page_layouts (layout_data) VALUES ('[{\"type\":\"forum.topics\",\"props\":{\"limit\":5}}]')");

        $command = new MigrateToV2Command($connection, new Translator());

        ob_start();
        $exitCode = $command->execute(['--dry-run']);
        $output = ob_get_clean();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('Dry run mode enabled', (string)$output);

        $checkTable = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='extension_state'");
        self::assertFalse($checkTable->fetchColumn());

        $stmt = $pdo->query("SELECT layout_data FROM page_layouts WHERE id = 1");
        $layoutData = (string)$stmt->fetchColumn();
        self::assertStringContainsString('"type":"forum.topics"', $layoutData);
    }

    public function testActualRunMigratesExtensionStateAndLayouts(): void
    {
        $connection = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $pdo = $connection->getPdo();

        $pdo->exec("CREATE TABLE settings (key VARCHAR(191) PRIMARY KEY, value TEXT)");
        $pdo->exec("INSERT INTO settings (key, value) VALUES ('disabled_plugins', '[\"blog_plugin\",\"chat_plugin\"]')");
        $pdo->exec("INSERT INTO settings (key, value) VALUES ('active_theme', 'non_existent_theme')");
        $pdo->exec("CREATE TABLE page_layouts (id INTEGER PRIMARY KEY AUTOINCREMENT, layout_data TEXT)");
        $pdo->exec("INSERT INTO page_layouts (layout_data) VALUES ('[{\"type\":\"forum.topics\",\"props\":{\"limit\":10}}]')");

        $command = new MigrateToV2Command($connection, new Translator());

        ob_start();
        $exitCode = $command->execute([]);
        $output = ob_get_clean();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('Migrated 2 extensions', (string)$output);
        self::assertStringContainsString('Migrated 1 PageBuilder layouts', (string)$output);

        $stmt = $pdo->query("SELECT extension_id, is_active FROM extension_state ORDER BY extension_id ASC");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        self::assertCount(2, $rows);
        self::assertSame('blog_plugin', $rows[0]['extension_id']);
        self::assertSame(0, (int)$rows[0]['is_active']);
        self::assertSame('chat_plugin', $rows[1]['extension_id']);
        self::assertSame(0, (int)$rows[1]['is_active']);

        $layoutStmt = $pdo->query("SELECT layout_data FROM page_layouts WHERE id = 1");
        $layoutData = (string)$layoutStmt->fetchColumn();
        self::assertStringContainsString('"component":"forum.thread_list"', $layoutData);

        $themeStmt = $pdo->query("SELECT value FROM settings WHERE key = 'active_theme'");
        self::assertSame('default', (string)$themeStmt->fetchColumn());
    }
}
