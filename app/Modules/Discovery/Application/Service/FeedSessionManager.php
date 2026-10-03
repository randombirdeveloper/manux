<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Exceptions\HttpException;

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

    public function getOrCreateSession(
        string $tenantId,
        int $userId,
        ?string $sessionId = null,
        string $source = 'all',
        string $sort = 'for_you'
    ): array {
        $now = date('Y-m-d H:i:s');

        $prefs = $this->preferenceService->getPreferences($tenantId, $userId);
        $prefVersion = (int)$prefs['revision'];

        if (!empty($sessionId)) {
            $session = $this->em->query('feed_sessions')
                ->where('session_id', $sessionId)
                ->first();

            if (!$session
                || (string)$session['tenant_id'] !== $tenantId
                || (int)$session['user_id'] !== $userId
                || (int)$session['preference_version'] !== $prefVersion
                || (isset($session['source']) && (string)$session['source'] !== $source)
                || (isset($session['sort']) && (string)$session['sort'] !== $sort)
                || strtotime((string)$session['expires_at']) <= time()
            ) {
                throw new HttpException(409, 'feeds.session_expired');
            }
            $createdAt = strtotime((string)$session['created_at']);
            $maxExpires = $createdAt + 7200;
            $newExpires = min($maxExpires, time() + 1800);
            $this->em->query('feed_sessions')
                ->where('session_id', $sessionId)
                ->update(['expires_at' => date('Y-m-d H:i:s', $newExpires)]);

            $session['expires_at'] = date('Y-m-d H:i:s', $newExpires);
            $session['source'] = $session['source'] ?? $source;
            $session['sort'] = $session['sort'] ?? $sort;
            return $session;
        }

        $newSessionId = bin2hex(random_bytes(16));
        $seed = random_int(1, 999999);
        $expiresAt = date('Y-m-d H:i:s', time() + 1800);

        $hasSourceCol = false;
        try {
            $this->em->query('feed_sessions')->select('source')->limit(0)->get();
            $hasSourceCol = true;
        } catch (\Throwable) {
            $hasSourceCol = false;
        }

        $insertData = [
            'session_id' => $newSessionId,
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'seed' => $seed,
            'algorithm_version' => 1,
            'preference_version' => $prefVersion,
            'expires_at' => $expiresAt,
            'created_at' => $now,
        ];
        if ($hasSourceCol) {
            $insertData['source'] = $source;
            $insertData['sort'] = $sort;
        }

        $this->em->query('feed_sessions')->insert($insertData);

        return [
            'session_id' => $newSessionId,
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'seed' => $seed,
            'algorithm_version' => 1,
            'preference_version' => $prefVersion,
            'source' => $source,
            'sort' => $sort,
            'expires_at' => $expiresAt,
            'created_at' => $now,
        ];
    }

    public function generateSessionItems(array $session, int $batchLimit = 100, int $currentRank = 0): void
    {
        $this->itemGenerator->generate(
            $this->em,
            $this->scoringEngine,
            $this->preferenceService,
            $session,
            $batchLimit,
            $currentRank
        );
    }

    public function getPreferences(string $tenantId, int $userId): array
    {
        return $this->preferenceService->getPreferences($tenantId, $userId);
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
