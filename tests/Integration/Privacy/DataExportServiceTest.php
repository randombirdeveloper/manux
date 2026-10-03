<?php

declare(strict_types=1);

namespace Tests\Integration\Privacy;

use App\Privacy\DataExportService;
use App\Tenancy\TenantContext;
use PDO;
use PHPUnit\Framework\TestCase;

final class DataExportServiceTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        TenantContext::reset();
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->pdo->exec('CREATE TABLE users (id INTEGER, username TEXT, email TEXT, password_hash TEXT, ip_address TEXT, tenant_id TEXT, PRIMARY KEY (id, tenant_id))');
        $this->pdo->exec('CREATE TABLE threads (id INTEGER, user_id INTEGER, title TEXT, tenant_id TEXT, PRIMARY KEY (id, tenant_id))');
        $this->pdo->exec('CREATE TABLE posts (id INTEGER, user_id INTEGER, thread_id INTEGER, content TEXT, tenant_id TEXT, PRIMARY KEY (id, tenant_id))');
        $this->pdo->exec('CREATE TABLE audit_logs (id INTEGER, user_id INTEGER, action TEXT, ip_address TEXT, created_at TEXT, tenant_id TEXT, PRIMARY KEY (id, tenant_id))');

        $this->pdo->exec("INSERT INTO users VALUES (1, 'john_doe', 'john@example.com', 'secret_hash', '10.0.0.50', 'tenant_a')");
        $this->pdo->exec("INSERT INTO threads VALUES (101, 1, 'Hello World', 'tenant_a')");
        $this->pdo->exec("INSERT INTO posts VALUES (201, 1, 101, 'My first post', 'tenant_a')");
        $this->pdo->exec("INSERT INTO audit_logs VALUES (301, 1, 'user.login', '10.0.0.50', '2026-09-20 12:00:00', 'tenant_a')");

        $this->pdo->exec("INSERT INTO users VALUES (1, 'john_b', 'john@tenant-b.com', 'secret_hash', '192.168.1.5', 'tenant_b')");
        $this->pdo->exec("INSERT INTO threads VALUES (102, 1, 'Tenant B Thread', 'tenant_b')");
    }

    protected function tearDown(): void
    {
        TenantContext::reset();
    }

    public function testExportUserDataScatteredAcrossTenant(): void
    {
        TenantContext::setTenantId('tenant_a');
        $service = new DataExportService($this->pdo);

        $export = $service->exportUserData(1);

        self::assertSame('1.0.0', $export['schema_version']);
        self::assertSame('tenant_a', $export['tenant_id']);
        self::assertSame(1, $export['user_id']);
        self::assertSame('john_doe', $export['profile']['username']);
        self::assertArrayNotHasKey('password_hash', $export['profile']);
        self::assertSame('10.0.0.0', $export['profile']['ip_address']);

        self::assertCount(1, $export['threads']);
        self::assertSame('Hello World', $export['threads'][0]['title']);

        self::assertCount(1, $export['posts']);
        self::assertSame('My first post', $export['posts'][0]['content']);

        self::assertCount(1, $export['activity_log']);
        self::assertSame('10.0.0.0', $export['activity_log'][0]['ip_address']);
    }

    public function testToJsonOutput(): void
    {
        TenantContext::setTenantId('tenant_a');
        $service = new DataExportService($this->pdo);

        $json = $service->toJson(1);
        self::assertJson($json);

        $decoded = json_decode($json, true);
        self::assertIsArray($decoded);
        self::assertSame('tenant_a', $decoded['tenant_id']);
    }
}
