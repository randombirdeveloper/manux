<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Database\Connection;
use PDO;

final class DigestTracker
{
    public function __construct(private Connection $connection)
    {
    }

    public function hasRunForPeriod(int $userId, string $frequency, string $periodKey): bool
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM outbox_messages WHERE event_type = :event AND payload LIKE :needle');
        $needle = '%"user_id":' . $userId . '%"period":"' . $periodKey . '"%';
        $stmt->execute([
            ':event' => 'digest.sent.' . $frequency,
            ':needle' => $needle,
        ]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function recordRun(int $userId, string $frequency, string $periodKey): void
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('INSERT INTO outbox_messages (event_type, payload, created_at) VALUES (:event, :payload, :created_at)');
        $stmt->execute([
            ':event' => 'digest.sent.' . $frequency,
            ':payload' => (string)json_encode(['user_id' => $userId, 'period' => $periodKey]),
            ':created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
