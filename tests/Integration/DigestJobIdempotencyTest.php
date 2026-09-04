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
        $pdo->exec('CREATE TABLE outbox_messages (id INTEGER PRIMARY KEY AUTOINCREMENT, event_name TEXT, event_type TEXT, payload TEXT, status TEXT, created_at TEXT, processed_at TEXT)');

        $this->connection = new Connection($pdo);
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
