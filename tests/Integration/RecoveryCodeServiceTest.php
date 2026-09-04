<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Plugins\TwoFactorAuthPlugin\Services\RecoveryCodeService;
use PDO;
use PHPUnit\Framework\TestCase;

final class RecoveryCodeServiceTest extends TestCase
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

    public function testGenerateCodesCreatesSpecifiedAmountOfUniqueCodes(): void
    {
        $codes = $this->service->generateCodes(10, 8);

        self::assertCount(8, $codes);
        self::assertCount(8, array_unique($codes));
        self::assertSame(8, $this->service->getRemainingCount(10));
    }

    public function testVerifyAndConsumeValidCodeOnce(): void
    {
        $codes = $this->service->generateCodes(10, 8);
        $firstCode = $codes[0];

        $result = $this->service->verifyAndConsumeCode(10, $firstCode);
        self::assertTrue($result);
        self::assertSame(7, $this->service->getRemainingCount(10));

        $secondAttempt = $this->service->verifyAndConsumeCode(10, $firstCode);
        self::assertFalse($secondAttempt);
        self::assertSame(7, $this->service->getRemainingCount(10));
    }

    public function testInvalidCodeIsRejected(): void
    {
        $this->service->generateCodes(10, 8);

        $result = $this->service->verifyAndConsumeCode(10, 'INVALIDCODE');
        self::assertFalse($result);
        self::assertSame(8, $this->service->getRemainingCount(10));
    }
}
