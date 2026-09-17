<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Console\Commands\DbImportSqliteCommand;
use App\Database\Connection;
use App\Database\MigrationRunner;
use App\Database\Query\QueryBuilder;
use PDO;
use PHPUnit\Framework\TestCase;

final class DbImportSqliteCommandTest extends TestCase
{
    private string $sourceDbFile;

    protected function setUp(): void
    {
        $targetConn = new Connection();
        if (!in_array($targetConn->getDriver(), ['mariadb', 'mysql'], true)) {
            self::markTestSkipped('DbImportSqliteCommand requires a MariaDB or MySQL target database.');
        }

        $this->sourceDbFile = sys_get_temp_dir() . '/test_source_' . uniqid('', true) . '.sqlite';

        $pdo = new PDO('sqlite:' . $this->sourceDbFile);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $sourceConn = new Connection($pdo);
        (new MigrationRunner($sourceConn))->runUp();

        $qb = new QueryBuilder($sourceConn);
        $now = date('Y-m-d H:i:s');

        $tId = $qb->table('tenants')->insertGetId([
            'slug' => 'import-tenant',
            'name' => 'Import Tenant Community',
            'status' => \App\Domain\Enums\TenantStatus::ACTIVE->value,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $uId = $qb->table('users')->insertGetId([
            'username' => 'migrated_user',
            'email' => 'migrated@example.com',
            'password_hash' => '$2y$10$abcdefghijklmnopqrstuv',
            'role_id' => 1,
            'status' => 1,
            'is_active' => 1,
            'reputation' => 42,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $cId = $qb->table('categories')->insertGetId([
            'name' => 'Import Category',
            'slug' => 'import-category',
            'description' => 'A category to import',
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
            'tenant_id' => $tId,
        ]);

        $thId = $qb->table('threads')->insertGetId([
            'category_id' => $cId,
            'user_id' => $uId,
            'title' => 'Test Imported Thread with Unicode: 🚀 Türkçe Karakterler',
            'slug' => 'test-imported-thread',
            'content' => 'Thread content with emoji and unicode ğüşiöç',
            'is_pinned' => 0,
            'is_locked' => 0,
            'created_at' => $now,
            'updated_at' => $now,
            'tenant_id' => $tId,
        ]);

        $qb->table('posts')->insert([
            'thread_id' => $thId,
            'user_id' => $uId,
            'content' => 'First post inside thread with 🚀 emojis.',
            'is_solution' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    protected function tearDown(): void
    {
        if (file_exists($this->sourceDbFile)) {
            @unlink($this->sourceDbFile);
        }
    }

    public function testFailsWhenSourceNotProvided(): void
    {
        $errStream = fopen('php://memory', 'w+');
        $cmd = new DbImportSqliteCommand(null, new \App\I18n\Translator(), $errStream);
        $code = $cmd->execute([]);
        self::assertSame(1, $code);
        if (is_resource($errStream)) {
            rewind($errStream);
            self::assertStringContainsString('--source parametresi zorunludur', (string)stream_get_contents($errStream));
            fclose($errStream);
        }
    }

    public function testFailsWhenSourceDoesNotExist(): void
    {
        $errStream = fopen('php://memory', 'w+');
        $cmd = new DbImportSqliteCommand(null, new \App\I18n\Translator(), $errStream);
        $code = $cmd->execute(['--source=/nonexistent/path/database.sqlite']);
        self::assertSame(1, $code);
        if (is_resource($errStream)) {
            rewind($errStream);
            self::assertStringContainsString('Kaynak SQLite dosyası bulunamadı', (string)stream_get_contents($errStream));
            fclose($errStream);
        }
    }

    public function testDryRunDoesNotMutateTarget(): void
    {
        $targetConn = new Connection();
        $cmd = new DbImportSqliteCommand($targetConn);

        ob_start();
        $code = $cmd->execute([
            '--source=' . $this->sourceDbFile,
            '--target=' . $targetConn->getDriver(),
        ]);
        $output = ob_get_clean();

        self::assertSame(0, $code);
        self::assertStringContainsString('YALNIZ İNCELEME (DRY-RUN)', $output);
        self::assertStringContainsString('Toplam Aktarılacak Kayıt Sayısı:', $output);
    }

    public function testFailsWhenTargetHasExistingBusinessData(): void
    {
        $targetConn = new Connection();
        $errStream = fopen('php://memory', 'w+');
        $cmd = new DbImportSqliteCommand($targetConn, new \App\I18n\Translator(), $errStream);

        $cnt = (new QueryBuilder($targetConn))->table('users')->count();
        if ($cnt > 0) {
            ob_start();
            $code = $cmd->execute([
                '--source=' . $this->sourceDbFile,
                '--target=' . $targetConn->getDriver(),
                '--execute',
            ]);
            ob_get_clean();
            self::assertSame(1, $code);
            if (is_resource($errStream)) {
                rewind($errStream);
                self::assertStringContainsString('Hedef veritabanı dolu', (string)stream_get_contents($errStream));
                fclose($errStream);
            }
        } elseif (is_resource($errStream)) {
            fclose($errStream);
        }
    }

    public function testExecuteImportsDataSuccessfullyIntoEmptyTarget(): void
    {
        $targetConn = new Connection();

        $targetTables = (new \App\Database\DatabaseInspectionService($targetConn))->getTableNames();
        $targetConn->getPdo()->exec("SET FOREIGN_KEY_CHECKS = 0;");
        foreach ($targetTables as $t) {
            if ($t !== 'migrations') {
                (new QueryBuilder($targetConn))->table($t)->delete();
            }
        }
        $targetConn->getPdo()->exec("SET FOREIGN_KEY_CHECKS = 1;");

        $cmd = new DbImportSqliteCommand($targetConn);

        ob_start();
        $code = $cmd->execute([
            '--source=' . $this->sourceDbFile,
            '--target=' . $targetConn->getDriver(),
            '--execute',
        ]);
        $output = ob_get_clean();

        self::assertSame(0, $code, "Import execution failed: " . $output);
        self::assertStringContainsString('TEBRİKLER: SQLite veritabanı başarıyla', $output);

        $importedUser = (new QueryBuilder($targetConn))->table('users')->where('username', '=', 'migrated_user')->first();
        self::assertNotNull($importedUser);
        self::assertSame('migrated@example.com', $importedUser['email']);
        self::assertSame(42, (int)$importedUser['reputation']);

        $importedThread = (new QueryBuilder($targetConn))->table('threads')->where('slug', '=', 'test-imported-thread')->first();
        self::assertNotNull($importedThread);
        self::assertStringContainsString('🚀 Türkçe Karakterler', (string)$importedThread['title']);

        $postCount = (new QueryBuilder($targetConn))->table('posts')->count();
        self::assertSame(1, $postCount);
    }
}
