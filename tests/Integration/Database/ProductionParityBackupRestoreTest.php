<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Database\Backup\BackupVerificationService;
use App\Database\Backup\DatabaseBackupService;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use PHPUnit\Framework\TestCase;

final class ProductionParityBackupRestoreTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($this->connection))->runUp();
        $this->em = new EntityManager($this->connection);
    }

    public function testDatabaseBackupAndVerificationDrill(): void
    {
        $this->em->query('users')->insert([
            'username' => 'prod_drill_user',
            'email' => 'drill@example.com',
            'password_hash' => '$argon2id$v=19$m=65536,t=4,p=1$fakehash',
            'role_id' => 5,
            'status' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $backupService = new DatabaseBackupService($this->connection);
        $verifyService = new BackupVerificationService($this->connection, $backupService);

        $tempSql = sys_get_temp_dir() . '/prod_parity_drill_' . bin2hex(random_bytes(6)) . '.sql';
        $result = $verifyService->verify($tempSql);

        self::assertSame('verified', $result['status']);
        self::assertTrue($result['parity']);
        self::assertGreaterThanOrEqual(1, $result['tables_verified']);
    }
}
