<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Domain\Entities\SystemSetting;
use Throwable;

class DefaultRealtimeStreamProvider implements RealtimeStreamProviderInterface
{
    private ?EntityStoreInterface $entityStore;
    private static array $inMemoryTypers = [];

    public function __construct(?EntityStoreInterface $entityStore = null)
    {
        $this->entityStore = $entityStore ?? (app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
    }

    public function broadcastEvent(string $channel, string $event, array $data): bool
    {
        try {
            if ($this->entityStore === null) {
                return false;
            }
            $payload = json_encode([
                'event' => $event,
                'channel' => $channel,
                'data' => $data,
                'timestamp' => microtime(true),
            ], JSON_UNESCAPED_UNICODE);

            $key = "sse_ev_{$channel}_" . uniqid('', true);
            $setting = new SystemSetting();
            $setting->key_name = $key;
            $setting->value_text = (string)$payload;
            $setting->updated_at = date('Y-m-d H:i:s');
            $this->entityStore->persist($setting);

            return true;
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
            if ($this->entityStore === null) {
                return [];
            }
            $safeLimit = max(1, min(100, $limit));
            $settings = $this->entityStore->findBy(
                SystemSetting::class,
                ['key_name' => ['LIKE', "sse_ev_{$channel}_%"]],
                ['updated_at' => 'DESC'],
                $safeLimit
            );
            foreach ($settings as $setting) {
                $decoded = json_decode($setting->value_text, true);
                if (is_array($decoded)) {
                    $events[] = $decoded;
                }
            }
        } catch (Throwable $e) {
            return [];
        }

        return array_reverse($events);
    }
}
