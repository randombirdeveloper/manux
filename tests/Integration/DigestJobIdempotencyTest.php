<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Notifications\DigestTracker;
use PDO;
use PHPUnit\Framework\TestCase;

final class DigestJobIdempotencyTest extends TestCase
{
    private Connection $connection;
    private DigestTracker $tracker;

    protected function setUp(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->connection = new Connection($pdo);
        (new \App\Database\MigrationRunner($this->connection))->runUp();
        $this->tracker = new DigestTracker(new \App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository($this->connection));
    }

    public function testDigestIsNotRunTwiceInSamePeriod(): void
    {
        $userId = 15;
        $frequency = 'daily';
        $periodKey = '2026-09-03';

        self::assertFalse($this->tracker->hasRunForPeriod($userId, $frequency, $periodKey));

        $this->tracker->recordRun($userId, $frequency, $periodKey);
        self::assertTrue($this->tracker->hasRunForPeriod($userId, $frequency, $periodKey));

        $differentPeriod = '2026-09-04';
        self::assertFalse($this->tracker->hasRunForPeriod($userId, $frequency, $differentPeriod));
    }
}
