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

        $pdo = $this->em->getConnection()->getPdo();
        $prefs = $this->preferenceService->getPreferences($tenantId, $userId);
        $learn = (bool)($prefs['learn_from_behavior'] ?? false);

        $events = array_slice($events, 0, 20);
        $processed = 0;
        $today = date('Y-m-d');
        $now = date('Y-m-d H:i:s');

        $chk = $pdo->prepare('
            SELECT COUNT(*) FROM feed_events 
            WHERE tenant_id = ? AND user_id = ? AND thread_id = ? AND event_type = ? AND event_date = ?
        ');

        $ins = $pdo->prepare('
            INSERT INTO feed_events (tenant_id, user_id, thread_id, event_type, event_payload, event_date, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');

        $catLookup = $pdo->prepare('SELECT category_id FROM threads WHERE id = ? LIMIT 1');

        foreach ($events as $event) {
            $threadId = (int)($event['thread_id'] ?? 0);
            $type = (string)($event['event_type'] ?? '');
            $payload = isset($event['payload']) && is_array($event['payload']) ? json_encode($event['payload']) : null;

            if ($threadId <= 0 || !in_array($type, ['impression', 'read', 'like', 'save', 'not_interested', 'click'], true)) {
                continue;
            }

            $chk->execute([$tenantId, $userId, $threadId, $type, $today]);
            if ((int)$chk->fetchColumn() === 0) {
                $ins->execute([$tenantId, $userId, $threadId, $type, $payload, $today, $now]);
                $processed++;

                
                if ($learn && in_array($type, ['read', 'like', 'save', 'not_interested'], true)) {
                    $catLookup->execute([$threadId]);
                    $catId = (int)$catLookup->fetchColumn();

                    if ($catId > 0) {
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
        }

        return ['processed' => $processed];
    }
}
