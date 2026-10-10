<?php

declare(strict_types=1);

namespace Tests\Integration\Queue;

use App\Database\Connection;
use App\Queue\AllowedJobRegistry;
use App\Queue\Jobs\AnonymizeUserAccountJob;
use App\Queue\Jobs\ExportUserDataJob;
use PDO;
use PHPUnit\Framework\TestCase;

class PrivacyJobsIntegrationTest extends TestCase
{
    private PDO $pdo;
    private string $tempExportFile;

    protected function setUp(): void
    {
        AllowedJobRegistry::reset();
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, tenant_id TEXT, username TEXT, email TEXT, password_hash TEXT, status TEXT, remember_token TEXT, two_factor_secret TEXT, two_factor_recovery_codes TEXT, bio TEXT, avatar TEXT, ip_address TEXT, created_at TEXT)');
        $this->pdo->exec('CREATE TABLE threads (id INTEGER PRIMARY KEY, tenant_id TEXT, user_id INTEGER, title TEXT, content TEXT, created_at TEXT)');
        $this->pdo->exec('CREATE TABLE posts (id INTEGER PRIMARY KEY, tenant_id TEXT, user_id INTEGER, thread_id INTEGER, content TEXT, created_at TEXT)');
        $this->pdo->exec('CREATE TABLE audit_logs (id INTEGER PRIMARY KEY, tenant_id TEXT, user_id INTEGER, action TEXT, entity_type TEXT, entity_id TEXT, changes_json TEXT, ip_address TEXT, created_at TEXT)');
        $this->pdo->exec('CREATE TABLE sessions (id INTEGER PRIMARY KEY, tenant_id TEXT, user_id INTEGER, payload TEXT)');
        $this->pdo->exec('CREATE TABLE notifications (id INTEGER PRIMARY KEY, tenant_id TEXT, user_id INTEGER, type TEXT)');
        $this->pdo->exec('CREATE TABLE bookmarks (id INTEGER PRIMARY KEY, tenant_id TEXT, user_id INTEGER, thread_id INTEGER)');

        $this->pdo->exec("INSERT INTO users (id, tenant_id, username, email, ip_address, status) VALUES (1, 'default', 'testuser', 'user@example.com', '127.0.0.1', 'active')");
        $this->pdo->exec("INSERT INTO threads (id, tenant_id, user_id, title) VALUES (10, 'default', 1, 'My Thread')");
        $this->pdo->exec("INSERT INTO posts (id, tenant_id, user_id, thread_id, content) VALUES (20, 'default', 1, 10, 'My Post')");
        $this->pdo->exec("INSERT INTO sessions (id, tenant_id, user_id) VALUES (1, 'default', 1)");

        Connection::setSharedInstance(new Connection($this->pdo));
        $this->tempExportFile = sys_get_temp_dir() . '/test_export_' . uniqid() . '.json';
    }

    protected function tearDown(): void
    {
        if (file_exists($this->tempExportFile)) {
            @unlink($this->tempExportFile);
        }
    }

    public function testExportUserDataJobGeneratesJsonOutput(): void
    {
        $job = new ExportUserDataJob(1, 'default', $this->tempExportFile);
        $job->handle();

        $this->assertFileExists($this->tempExportFile);
        $content = (string)file_get_contents($this->tempExportFile);
        $data = json_decode($content, true);

        $this->assertIsArray($data);
        $this->assertSame(1, $data['user_id']);
        $this->assertCount(1, $data['threads']);
        $this->assertCount(1, $data['posts']);
    }

    public function testAnonymizeUserAccountJobAnonymizesUser(): void
    {
        $job = new AnonymizeUserAccountJob(1, 'default', false);
        $job->handle();

        $stmt = $this->pdo->query('SELECT * FROM users WHERE id = 1');
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertNotFalse($user);
        $this->assertSame('deleted', $user['status']);
        $this->assertStringStartsWith('deleted_user_', $user['username']);
        $this->assertStringEndsWith('@privacy.local', $user['email']);

        $stmtSessions = $this->pdo->query('SELECT COUNT(*) FROM sessions WHERE user_id = 1');
        $this->assertSame(0, (int)$stmtSessions->fetchColumn());
    }

    public function testAllowedJobRegistryDiscoversPrivacyJobs(): void
    {
        $jobs = AllowedJobRegistry::resolveAllowedJobs();
        $this->assertContains(ExportUserDataJob::class, $jobs);
        $this->assertContains(AnonymizeUserAccountJob::class, $jobs);
    }
}
