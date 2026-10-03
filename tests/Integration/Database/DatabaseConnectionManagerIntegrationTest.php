<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Database\DatabaseConnectionManager;
use App\Database\DatabaseManagerInterface;
use PDO;
use PHPUnit\Framework\TestCase;

final class DatabaseConnectionManagerIntegrationTest extends TestCase
{
    public function testReturnsWriteAndReadConnections(): void
    {
        $writePdo = $this->createMock(PDO::class);
        $readPdo = $this->createMock(PDO::class);

        $dbManager = $this->createMock(DatabaseManagerInterface::class);
        $dbManager->method('pdo')->willReturnCallback(function (?string $name) use ($writePdo, $readPdo) {
            return $name === 'read' ? $readPdo : $writePdo;
        });

        $manager = new DatabaseConnectionManager($dbManager);
        $this->assertSame($writePdo, $manager->getWritePdo());
        $this->assertSame($readPdo, $manager->getReadPdo());
    }

    public function testPinningForcesReadToMaster(): void
    {
        $writePdo = $this->createMock(PDO::class);
        $readPdo = $this->createMock(PDO::class);

        $dbManager = $this->createMock(DatabaseManagerInterface::class);
        $dbManager->method('pdo')->willReturnCallback(function (?string $name) use ($writePdo, $readPdo) {
            return $name === 'read' ? $readPdo : $writePdo;
        });

        $manager = new DatabaseConnectionManager($dbManager);
        $this->assertFalse($manager->isPinnedToMaster());

        $manager->pinToMasterFor(10);
        $this->assertTrue($manager->isPinnedToMaster());
        $this->assertSame($writePdo, $manager->getReadPdo());
    }
}
