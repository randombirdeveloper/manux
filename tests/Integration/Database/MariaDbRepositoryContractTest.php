<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\User;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use PDO;
use PHPUnit\Framework\TestCase;
use App\Infrastructure\Persistence\Metadata\EntityMetadataRegistry;
use App\Infrastructure\Persistence\SchemaDriftInspector;
use Database\Seeders\DatabaseSeeder;
use App\Domain\Entities\FailedJob;
use App\Domain\Entities\Report;
use App\Infrastructure\Persistence\EntityFailedJobRepository;
use App\Infrastructure\Persistence\EntityReportRepository;
use App\View\PageBuilder\LayoutManager;
use App\View\ThemeCustomizer;

final class MariaDbRepositoryContractTest extends TestCase
{
    public function testUserRepositoryPersistsAndFindsCanonicalUser(): void
    {
        $connection = $this->connection();
        (new MigrationRunner($connection))->runUp();
        $repository = new EntityManagerUserRepository(new EntityManager($connection));
        $user = new User();
        $suffix = bin2hex(random_bytes(6));
        $user->username = 'mariadb-contract-' . $suffix;
        $user->email = 'mariadb-contract-' . $suffix . '@example.test';
        $user->password_hash = password_hash('mariadb-contract-password', PASSWORD_ARGON2ID);
        $repository->save($user);

        self::assertNotNull($user->id);
        self::assertSame($user->id, $repository->findByEmail($user->email)?->id);
    }

    public function testLegacySnapshotUpgradePreservesConversationAndTokenData(): void
    {
        $connection = $this->connection();
        $pdo = $connection->getPdo();
        $this->purge($pdo);
        $legacyDirectory = sys_get_temp_dir() . '/forumm-mariadb-legacy-' . bin2hex(random_bytes(6));
        mkdir($legacyDirectory, 0775, true);
        foreach (glob(dirname(__DIR__, 3) . '/database/migrations/*.php') ?: [] as $migration) {
            $name = basename($migration);
            if (preg_match('/^(?:000|000b|000c|00[1-9]|0[12][0-9]|030|031)_/', $name) === 1) {
                copy($migration, $legacyDirectory . '/' . $name);
            }
        }

        try {
            (new MigrationRunner($connection, $legacyDirectory))->runUp();
            $pdo->exec("INSERT INTO conversation_messages (conversation_id, user_id, content, created_at) VALUES (1, 7, 'legacy-mariadb-message', '2026-08-28 00:00:00')");
            $hash = hash('sha256', 'legacy-personal-token');
            $statement = $pdo->prepare("INSERT INTO personal_access_tokens (tokenable_id, name, token, abilities, created_at) VALUES (7, 'legacy', :token, '[\"thread.view\"]', '2026-08-28 00:00:00')");
            $statement->execute(['token' => $hash]);

            (new MigrationRunner($connection))->runUp();
            $message = $pdo->query('SELECT sender_id, message FROM conversation_messages LIMIT 1')->fetch(PDO::FETCH_ASSOC);
            $token = $pdo->query('SELECT user_id, token_hash, abilities_json FROM personal_access_tokens LIMIT 1')->fetch(PDO::FETCH_ASSOC);

            self::assertSame('7', (string)$message['sender_id']);
            self::assertSame('legacy-mariadb-message', $message['message']);
            self::assertSame('7', (string)$token['user_id']);
            self::assertSame($hash, $token['token_hash']);
            self::assertSame('["thread.view"]', $token['abilities_json']);
        } finally {
            foreach (glob($legacyDirectory . '/*.php') ?: [] as $file) {
                unlink($file);
            }
            rmdir($legacyDirectory);
        }
    }

    public function testFreshMigrationSeedRollbackAndReapplyContracts(): void
    {
        $connection = $this->connection();
        $pdo = $connection->getPdo();
        $this->purge($pdo);
        $runner = new MigrationRunner($connection);

        $first = $runner->runUp();
        self::assertNotEmpty($first);
        self::assertSame([], $runner->runUp());

        $pluginMigrations = [
            new \App\Plugins\ThreadSeoPlugin\Migrations\CreateCategorySeoMetadataTable(),
            new \App\Plugins\HoneypotAuthPlugin\Migrations\CreateHoneypotLoginsTable(),
        ];
        foreach ($pluginMigrations as $pm) {
            $pm->up($pdo);
        }

        self::assertSame([], (new SchemaDriftInspector($connection, new EntityMetadataRegistry()))->inspect());

        $origUsername = $_ENV['ADMIN_INITIAL_USERNAME'] ?? null;
        $origEmail = $_ENV['ADMIN_INITIAL_EMAIL'] ?? null;
        $origPassword = $_ENV['ADMIN_INITIAL_PASSWORD'] ?? null;

        try {
            $_ENV['ADMIN_INITIAL_USERNAME'] = 'mariadb-admin';
            $_ENV['ADMIN_INITIAL_EMAIL'] = 'mariadb-admin@example.test';
            $_ENV['ADMIN_INITIAL_PASSWORD'] = 'mariadb-test-admin-password';
            $seeder = new DatabaseSeeder();
            $entityManager = new EntityManager($connection);
            $seeder->run($entityManager);
            $firstCounts = [
                'roles' => (int)$pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn(),
                'permissions' => (int)$pdo->query('SELECT COUNT(*) FROM permissions')->fetchColumn(),
                'role_permissions' => (int)$pdo->query('SELECT COUNT(*) FROM role_permissions')->fetchColumn(),
                'users' => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            ];
            $seeder->run($entityManager);
            $secondCounts = [
                'roles' => (int)$pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn(),
                'permissions' => (int)$pdo->query('SELECT COUNT(*) FROM permissions')->fetchColumn(),
                'role_permissions' => (int)$pdo->query('SELECT COUNT(*) FROM role_permissions')->fetchColumn(),
                'users' => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            ];

            self::assertSame($firstCounts, $secondCounts);
            self::assertSame(0, (int)$pdo->query('SELECT COUNT(*) FROM role_permissions rp LEFT JOIN roles r ON r.id = rp.role_id WHERE r.id IS NULL')->fetchColumn());
            self::assertSame(0, (int)$pdo->query('SELECT COUNT(*) FROM role_permissions rp LEFT JOIN permissions p ON p.id = rp.permission_id WHERE p.id IS NULL')->fetchColumn());
        } finally {
            if ($origUsername !== null) {
                $_ENV['ADMIN_INITIAL_USERNAME'] = $origUsername;
            } else {
                unset($_ENV['ADMIN_INITIAL_USERNAME']);
            }
            if ($origEmail !== null) {
                $_ENV['ADMIN_INITIAL_EMAIL'] = $origEmail;
            } else {
                unset($_ENV['ADMIN_INITIAL_EMAIL']);
            }
            if ($origPassword !== null) {
                $_ENV['ADMIN_INITIAL_PASSWORD'] = $origPassword;
            } else {
                unset($_ENV['ADMIN_INITIAL_PASSWORD']);
            }
        }

        foreach (array_reverse($pluginMigrations) as $pm) {
            $pm->down($pdo);
        }

        $rolledBack = $runner->rollback();
        self::assertSame(array_reverse($first), $rolledBack);
        self::assertSame($first, $runner->runUp());
    }

    public function testBoundedContextRepositoryContracts(): void
    {
        $connection = $this->connection();
        $this->purge($connection->getPdo());
        (new MigrationRunner($connection))->runUp();
        $store = new EntityManager($connection);

        $layouts = new LayoutManager(new \App\Modules\Experience\Infrastructure\Persistence\DatabasePageLayoutRepository($connection));
        $layoutId = $layouts->saveLayout('Contract Layout', 'contract-layout', ['sections' => []]);
        self::assertGreaterThan(0, $layoutId);
        self::assertSame([], $layouts->getLayoutBySlug('contract-layout')['layout_data']['sections']);

        $themes = new ThemeCustomizer(new \App\Modules\Experience\Infrastructure\Persistence\DatabaseThemeCustomizationRepository($connection));
        self::assertTrue($themes->saveCustomization('default', 'colors', 'primary', '#123456'));
        self::assertSame('#123456', $themes->getCustomizations('default')['colors']['primary']);

        $reports = new EntityReportRepository($store);
        $report = new Report();
        $report->reporter_id = 1;
        $report->target_type = 'thread';
        $report->target_id = 1;
        $report->reason = 'contract';
        $report->setStatus(\App\Domain\Enums\ReportStatus::PENDING);
        $reports->save($report);
        self::assertSame($report->id, $reports->findById((int)$report->id)?->id);

        $failedJobs = new EntityFailedJobRepository($store);
        $failedJob = new FailedJob();
        $failedJob->queue = 'contract';
        $failedJob->payload = 'payload';
        $failedJob->exception = 'exception';
        $failedJobs->save($failedJob);
        self::assertSame(1, $failedJobs->count());
        self::assertSame(1, $failedJobs->purge());
    }

    private array $createdDatabases = [];

    protected function tearDown(): void
    {
        foreach ($this->createdDatabases as $dbName) {
            try {
                $host = (string)($_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: '127.0.0.1');
                $port = (string)($_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: '3306');
                $user = (string)($_ENV['DB_USERNAME'] ?? getenv('DB_USERNAME') ?: 'forum_user');
                $pass = (string)($_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?: 'forum_secret');
                $serverPdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                $serverPdo->exec("DROP DATABASE IF EXISTS `{$dbName}`");
            } catch (\Throwable) {
            }
        }
        $this->createdDatabases = [];
        parent::tearDown();
    }

    private function connection(): Connection
    {
        $dsn = (string)($_ENV['TEST_MARIADB_DSN'] ?? getenv('TEST_MARIADB_DSN') ?: '');
        if ($dsn !== '') {
            return new Connection(new PDO(
                $dsn,
                (string)($_ENV['TEST_MARIADB_USERNAME'] ?? getenv('TEST_MARIADB_USERNAME') ?: ''),
                (string)($_ENV['TEST_MARIADB_PASSWORD'] ?? getenv('TEST_MARIADB_PASSWORD') ?: ''),
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            ));
        }

        $host = (string)($_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: '127.0.0.1');
        $port = (string)($_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: '3306');
        $user = (string)($_ENV['DB_USERNAME'] ?? getenv('DB_USERNAME') ?: 'forum_user');
        $pass = (string)($_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?: 'forum_secret');
        $driver = (string)($_ENV['DB_CONNECTION'] ?? getenv('DB_CONNECTION') ?: 'mariadb');

        if (!in_array($driver, ['mariadb', 'mysql'], true)) {
            self::markTestSkipped('tests.mariadb.dsn_missing');
        }

        try {
            $dbName = 'manux_test_repo_' . bin2hex(random_bytes(4));
            $this->createdDatabases[] = $dbName;
            $serverPdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 2,
            ]);
            $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

            return new Connection(new PDO(
                "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4",
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_TIMEOUT => 2,
                ]
            ));
        } catch (\Throwable $e) {
            self::markTestSkipped('MariaDB connection unavailable: ' . $e->getMessage());
        }
    }

    private function purge(PDO $pdo): void
    {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
            if (preg_match('/^[A-Za-z0-9_]+$/', (string)$table) === 1) {
                $pdo->exec('DROP TABLE `' . $table . '`');
            }
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}
