<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Console\Commands\MigrateDryRunCommand;
use App\Database\Connection;
use App\Database\MigrationRunner;
use PDO;
use PHPUnit\Framework\TestCase;

final class MigrateDryRunCommandTest extends TestCase
{
    public function testMigrateDryRunCommandWithNoPending(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $conn = new Connection($pdo);
        $tempDir = sys_get_temp_dir() . '/test_mig_' . bin2hex(random_bytes(4));
        @mkdir($tempDir, 0755, true);

        $runner = new MigrationRunner($conn, $tempDir);
        $cmd = new MigrateDryRunCommand($runner);

        self::assertSame('migrate:dry-run', $cmd->getName());
        self::assertNotEmpty($cmd->getDescription());

        ob_start();
        $code = $cmd->execute([]);
        $output = (string)ob_get_clean();

        self::assertSame(0, $code);
        self::assertStringContainsString('Database Migration Dry Run', $output);

        @rmdir($tempDir);
    }

    public function testMigrateDryRunCommandWithPendingMigration(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $conn = new Connection($pdo);
        $tempDir = sys_get_temp_dir() . '/test_mig_' . bin2hex(random_bytes(4));
        @mkdir($tempDir, 0755, true);

        file_put_contents($tempDir . '/001_create_test.php', '<?php return new class extends \App\Database\Migration { public function up($pdo): void {} };');

        $runner = new MigrationRunner($conn, $tempDir);
        $cmd = new MigrateDryRunCommand($runner);

        ob_start();
        $code = $cmd->execute([]);
        $output = (string)ob_get_clean();

        self::assertSame(0, $code);
        self::assertStringContainsString('001_create_test', $output);

        @unlink($tempDir . '/001_create_test.php');
        @rmdir($tempDir);
    }

    public function testMigrateDryRunCommandWithDestructiveOperation(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $conn = new Connection($pdo);
        $tempDir = sys_get_temp_dir() . '/test_mig_' . bin2hex(random_bytes(4));
        @mkdir($tempDir, 0755, true);

        file_put_contents($tempDir . '/002_drop_test.php', '<?php return new class extends \App\Database\Migration { public function up($pdo): void { $pdo->exec("DROP TABLE old_users"); } };');

        $runner = new MigrationRunner($conn, $tempDir);
        $cmd = new MigrateDryRunCommand($runner);

        ob_start();
        $code = $cmd->execute([]);
        $output = (string)ob_get_clean();

        self::assertSame(2, $code);
        self::assertStringContainsString('DESTRUCTIVE WARNING', $output);

        @unlink($tempDir . '/002_drop_test.php');
        @rmdir($tempDir);
    }
}
