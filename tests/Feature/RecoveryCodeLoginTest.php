<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\Connection;
use App\Database\MigrationRunner;
use App\Plugins\TwoFactorAuthPlugin\Services\RecoveryCodeService;
use PHPUnit\Framework\TestCase;

final class RecoveryCodeLoginTest extends TestCase
{
    private Connection $connection;
    private RecoveryCodeService $recoveryService;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($this->connection))->runUp();
        $this->recoveryService = new RecoveryCodeService(new \App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseRecoveryCodeRepository(new \App\Database\EntityManager($this->connection)));
    }

    public function testRecoveryCodeCanAuthenticateUserAndCannotBeReused(): void
    {
        $userId = 42;
        $codes = $this->recoveryService->generateCodes($userId, 8);
        $testCode = $codes[2];

        $authenticated = $this->recoveryService->verifyAndConsumeCode($userId, $testCode);
        self::assertTrue($authenticated);

        $reused = $this->recoveryService->verifyAndConsumeCode($userId, $testCode);
        self::assertFalse($reused);

        $otherCode = $codes[5];
        $secondSuccess = $this->recoveryService->verifyAndConsumeCode($userId, $otherCode);
        self::assertTrue($secondSuccess);
        self::assertSame(6, $this->recoveryService->getRemainingCount($userId));
    }
}
