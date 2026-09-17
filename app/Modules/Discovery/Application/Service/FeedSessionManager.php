<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Database\Connection;
use App\Database\EntityManager;
use PDO;

class FeedSessionManager
{
    private EntityManager $em;
    private FeedScoringEngine $scoringEngine;
    private FeedPreferenceService $preferenceService;
    private FeedSessionItemGenerator $itemGenerator;
    private FeedCursorService $cursorService;

    public function __construct(
        ?EntityManager $em = null,
        ?FeedScoringEngine $scoringEngine = null,
        ?FeedPreferenceService $preferenceService = null,
        ?FeedSessionItemGenerator $itemGenerator = null,
        ?FeedCursorService $cursorService = null
    ) {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityManager::class)
            ? app(EntityManager::class)
            : new EntityManager(new Connection()));
        $this->scoringEngine = $scoringEngine ?? new FeedScoringEngine();
        $this->preferenceService = $preferenceService ?? new FeedPreferenceService($this->em);
        $this->itemGenerator = $itemGenerator ?? new FeedSessionItemGenerator();
        $this->cursorService = $cursorService ?? new FeedCursorService();
    }

    public function getOrCreateSession(string $tenantId, int $userId, ?string $sessionId = null): array
    {
        $pdo = $this->em->getConnection()->getPdo();
        $now = date('Y-m-d H:i:s');

        if (!empty($sessionId)) {
            $stmt = $pdo->prepare('SELECT * FROM feed_sessions WHERE session_id = ? AND tenant_id = ? AND expires_at > ? LIMIT 1');
            $stmt->execute([$sessionId, $tenantId, $now]);
            $session = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($session) {
                $createdAt = strtotime((string)$session['created_at']);
                $maxExpires = $createdAt + 7200;
                $newExpires = min($maxExpires, time() + 1800);
                $upd = $pdo->prepare('UPDATE feed_sessions SET expires_at = ? WHERE session_id = ?');
                $upd->execute([date('Y-m-d H:i:s', $newExpires), $sessionId]);
                $session['expires_at'] = date('Y-m-d H:i:s', $newExpires);
                return $session;
            }
        }

        $newSessionId = bin2hex(random_bytes(16));
        $seed = random_int(1, 999999);
        $prefs = $this->preferenceService->getPreferences($tenantId, $userId);
        $prefVersion = (int)$prefs['revision'];
        $expiresAt = date('Y-m-d H:i:s', time() + 1800);

        $ins = $pdo->prepare('
            INSERT INTO feed_sessions (session_id, tenant_id, user_id, seed, algorithm_version, preference_version, expires_at, created_at)
            VALUES (?, ?, ?, ?, 1, ?, ?, ?)
        ');
        $ins->execute([$newSessionId, $tenantId, $userId, $seed, $prefVersion, $expiresAt, $now]);

        return [
            'session_id' => $newSessionId,
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'seed' => $seed,
            'algorithm_version' => 1,
            'preference_version' => $prefVersion,
            'expires_at' => $expiresAt,
            'created_at' => $now,
        ];
    }

    public function generateSessionItems(array $session, int $batchLimit = 100): void
    {
        $this->itemGenerator->generate(
            $this->em,
            $this->scoringEngine,
            $this->preferenceService,
            $session,
            $batchLimit
        );
    }

    public function encodeCursor(string $sessionId, int $rankPosition): string
    {
        return $this->cursorService->encode($sessionId, $rankPosition);
    }

    public function decodeCursor(string $cursor): ?array
    {
        return $this->cursorService->decode($cursor);
    }
}
