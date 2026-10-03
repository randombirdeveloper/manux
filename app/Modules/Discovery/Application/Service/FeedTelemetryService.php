<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Database\Connection;
use App\Database\EntityManager;

class FeedTelemetryService
{
    private EntityManager $em;
    private FeedPreferenceService $preferenceService;

    public function __construct(
        ?EntityManager $em = null,
        ?FeedPreferenceService $preferenceService = null
    ) {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityManager::class)
            ? app(EntityManager::class)
            : new EntityManager(new Connection()));
        $this->preferenceService = $preferenceService ?? new FeedPreferenceService($this->em);
    }

    public function recordEvents(string $tenantId, int $userId, array $events): array
    {
        if ($userId <= 0 || empty($events)) {
            return ['processed' => 0];
        }

        $prefs = $this->preferenceService->getPreferences($tenantId, $userId);
        $learn = (bool)($prefs['learn_from_behavior'] ?? false);
        if (!$learn) {
            return ['processed' => 0];
        }

        $events = array_slice($events, 0, 20);
        $processed = 0;
        $today = date('Y-m-d');
        $now = date('Y-m-d H:i:s');

        foreach ($events as $event) {
            $threadId = (int)($event['thread_id'] ?? 0);
            $type = (string)($event['event_type'] ?? '');
            $payload = isset($event['payload']) && is_array($event['payload']) ? json_encode($event['payload']) : null;

            if ($threadId <= 0 || !in_array($type, ['impression', 'read', 'like', 'save', 'not_interested', 'click'], true)) {
                continue;
            }

            $feature = $this->em->query('feed_topic_features')
                ->select('category_id')
                ->where('tenant_id', $tenantId)
                ->where('thread_id', $threadId)
                ->first();
            $catId = (int)($feature['category_id'] ?? 0);
            if ($catId <= 0) {
                continue;
            }

            $exists = $this->em->query('feed_events')
                ->where('tenant_id', $tenantId)
                ->where('user_id', $userId)
                ->where('thread_id', $threadId)
                ->where('event_type', $type)
                ->where('event_date', $today)
                ->count();

            if ($exists === 0) {
                $this->em->query('feed_events')->insert([
                    'tenant_id' => $tenantId,
                    'user_id' => $userId,
                    'thread_id' => $threadId,
                    'event_type' => $type,
                    'event_payload' => $payload,
                    'event_date' => $today,
                    'created_at' => $now,
                ]);
                $processed++;

                if (in_array($type, ['read', 'like', 'save', 'not_interested'], true)) {
                    $delta = match ($type) {
                        'read' => 1.0,
                        'like' => 2.0,
                        'save' => 3.0,
                        default => -2.0,
                    };

                    $this->preferenceService->adjustAffinity($tenantId, $userId, 'category', $catId, $delta);
                }
            }
        }

        return ['processed' => $processed];
    }
}
