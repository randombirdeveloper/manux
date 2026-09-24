<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\MigrationRunner;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MigrationLockTest extends TestCase
{
    private string $tempSqliteFile;

    protected function setUp(): void
    {
        $this->tempSqliteFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_lock_db_' . uniqid('', true) . '.sqlite';
    }

    protected function tearDown(): void
    {
        if (file_exists($this->tempSqliteFile)) {
            @unlink($this->tempSqliteFile);
        }
    }

    public function testMigrationLockAcquiresAndReleases(): void
    {
        $connection = new Connection([
            'driver' => 'sqlite',
            'database' => $this->tempSqliteFile,
        ]);

        $acquired1 = $connection->acquireLock('test_mutex', 1);
        $this->assertTrue($acquired1);

        $released = $connection->releaseLock('test_mutex');
        $this->assertTrue($released);
    }

    public function testMigrationRunnerThrowsExceptionWhenLockFails(): void
    {
        $mockConnection = $this->createMock(Connection::class);
        $mockConnection->method('acquireLock')->willReturn(false);

        $runner = new MigrationRunner($mockConnection, sys_get_temp_dir());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Failed to acquire migration lock.');
        $runner->runUp();
    }

    public function testMigrationRunnerRollbackThrowsExceptionWhenLockFails(): void
    {
        $mockConnection = $this->createMock(Connection::class);
        $mockConnection->method('acquireLock')->willReturn(false);

        $runner = new MigrationRunner($mockConnection, sys_get_temp_dir());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Failed to acquire migration lock.');
        $runner->rollback();
    }
}
