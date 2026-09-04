<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Plugins\TwoFactorAuthPlugin\Services\RecoveryCodeService;
use PDO;
use PHPUnit\Framework\TestCase;

final class TwoFactorRegenerateCodesTest extends TestCase
{
    private Connection $connection;
    private RecoveryCodeService $service;

    protected function setUp(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE two_factor_recovery_codes (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, code_hash TEXT, used_at TEXT NULL, created_at TEXT)');

        $this->connection = new Connection($pdo);
        $this->service = new RecoveryCodeService(new \App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseRecoveryCodeRepository(new \App\Database\EntityManager($this->connection)));
    }

    public function testRegeneratingCodesInvalidatesAllOldCodes(): void
    {
        $userId = 25;
        $batch1 = $this->service->generateCodes($userId, 8);
        self::assertCount(8, $batch1);

        $validOldCode = $batch1[0];

        $batch2 = $this->service->generateCodes($userId, 8);
        self::assertCount(8, $batch2);

        $oldCodeUsable = $this->service->verifyAndConsumeCode($userId, $validOldCode);
        self::assertFalse($oldCodeUsable);

        $newCodeUsable = $this->service->verifyAndConsumeCode($userId, $batch2[0]);
        self::assertTrue($newCodeUsable);
    }
}
