<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Database\Connection;
use PDO;
use Throwable;

class DefaultRealtimeStreamProvider implements RealtimeStreamProviderInterface
{
    private Connection $connection;
    private static array $inMemoryTypers = [];

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? (app()->has(Connection::class) ? app(Connection::class) : new Connection());
    }

    public function broadcastEvent(string $channel, string $event, array $data): bool
    {
        try {
            $pdo = $this->connection->getPdo();
            $payload = json_encode([
                'event' => $event,
                'channel' => $channel,
                'data' => $data,
                'timestamp' => microtime(true),
            ], JSON_UNESCAPED_UNICODE);

            $key = "sse_ev_{$channel}_" . uniqid('', true);
            $stmt = $pdo->prepare("INSERT INTO system_settings (`key`, `value`, `created_at`, `updated_at`) VALUES (:k, :v, datetime('now'), datetime('now'))");
            if ($stmt !== false) {
                $stmt->execute(['k' => $key, 'v' => $payload]);
                return true;
            }
            return false;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function recordTyping(string $channel, int $userId, string $username): bool
    {
        self::$inMemoryTypers[$channel][$userId] = [
            'username' => $username,
            'time' => time(),
        ];
        return true;
    }

    public function getActiveTypers(string $channel): array
    {
        $cutoff = time() - 4;
        $active = [];

        if (isset(self::$inMemoryTypers[$channel])) {
            foreach (self::$inMemoryTypers[$channel] as $uid => $meta) {
                if ($meta['time'] >= $cutoff) {
                    $active[] = $meta['username'];
                } else {
                    unset(self::$inMemoryTypers[$channel][$uid]);
                }
            }
        }

        return array_values(array_unique($active));
    }

    public function getChannelHistory(string $channel, int $limit = 20): array
    {
        $events = [];
        try {
            $pdo = $this->connection->getPdo();
            $safeLimit = max(1, min(100, $limit));
            $stmt = $pdo->prepare("SELECT `value` FROM system_settings WHERE `key` LIKE :prefix ORDER BY id DESC LIMIT {$safeLimit}");
            if ($stmt !== false) {
                $stmt->execute(['prefix' => "sse_ev_{$channel}_%"]);
                while ($val = $stmt->fetchColumn()) {
                    $decoded = json_decode((string)$val, true);
                    if (is_array($decoded)) {
                        $events[] = $decoded;
                    }
                }
            }
        } catch (Throwable $e) {
            return [];
        }

        return array_reverse($events);
    }
}
