<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\MigrationRunner;
use App\Plugins\TwoFactorAuthPlugin\Services\RecoveryCodeService;
use PHPUnit\Framework\TestCase;

final class TwoFactorRegenerateCodesTest extends TestCase
{
    private Connection $connection;
    private RecoveryCodeService $service;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($this->connection))->runUp();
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
