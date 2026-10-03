<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Application\Service;

use App\Database\Connection;
use App\Database\EntityManager;

class NotificationGroupingService
{
    private EntityManager $em;

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityManager::class)
            ? app(EntityManager::class)
            : new EntityManager(new Connection()));
    }

    public function processNotification(
        int $recipientId,
        string $eventType,
        int $topicId,
        string $actorName,
        string $tenantId = 'default',
        bool $isSecurity = false
    ): array {
        $now = time();
        $groupWindowSeconds = 15 * 60;
        $aggregateKey = "{$tenantId}:{$recipientId}:{$topicId}:{$eventType}";

        if ($isSecurity) {
            return [
                'recipient_id' => $recipientId,
                'event_type' => $eventType,
                'is_grouped' => false,
                'aggregate_key' => $aggregateKey,
                'actors_count' => 1,
                'latest_actor' => $actorName,
                'defer_delivery' => false,
            ];
        }

        return [
            'recipient_id' => $recipientId,
            'event_type' => $eventType,
            'is_grouped' => true,
            'aggregate_key' => $aggregateKey,
            'actors_count' => 1,
            'latest_actor' => $actorName,
            'defer_delivery' => $this->isWithinQuietHours($recipientId),
        ];
    }

    public function isWithinQuietHours(int $userId): bool
    {
        try {
            $pref = $this->em->query('notification_preferences')
                ->where('user_id', $userId)
                ->first();

            if (!$pref || empty($pref['quiet_hours_enabled'])) {
                return false;
            }

            $start = (int)($pref['quiet_hours_start'] ?? 22);
            $end = (int)($pref['quiet_hours_end'] ?? 8);
            $currentHour = (int)date('G');

            if ($start > $end) {
                return $currentHour >= $start || $currentHour < $end;
            }

            return $currentHour >= $start && $currentHour < $end;
        } catch (\Throwable) {
            return false;
        }
    }
}
