<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Auth\JwtManager;
use App\Auth\PersonalAccessToken;
use App\Exceptions\ForbiddenException;
use App\Exceptions\HttpException;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Modules\Discovery\Application\Service\DiscoveryFeedQueryService;
use App\Modules\Discovery\Application\Service\FeedPreferenceService;
use App\Modules\Discovery\Application\Service\FeedTelemetryService;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use Psr\Http\Message\ServerRequestInterface;

class DiscoveryApiController extends ApiController
{
    public function __construct(
        private DiscoveryFeedQueryService $feedService,
        private FeedPreferenceService $preferenceService,
        private FeedTelemetryService $telemetryService,
        private UserRepositoryInterface $userRepository,
        private RoleRepositoryInterface $roleRepository,
        ?PersonalAccessToken $patManager = null,
        ?JwtManager $jwtManager = null
    ) {
        parent::__construct($patManager, $jwtManager);
    }

    private function tenantId(ServerRequestInterface $request): string
    {
        $tenant = $request->getAttribute('tenant_id');
        return is_string($tenant) && $tenant !== '' ? $tenant : 'default';
    }

    private function resolveUserRoleId(int $userId): int
    {
        if ($userId > 0) {
            $user = $this->userRepository->find($userId);
            if ($user !== null && (int)$user->role_id > 0) {
                return (int)$user->role_id;
            }
        }

        $guest = $this->roleRepository->findByCode('guest') ?? $this->roleRepository->findOneBy(['name' => 'guest']);
        return $guest !== null ? (int)$guest->id : 5;
    }

    private function feedOwnerId(ServerRequestInterface $request, int $userId): int
    {
        if ($userId > 0) {
            return $userId;
        }

        $cookieName = session_name();
        $cookies = $request->getCookieParams();
        $sessionKey = (string)session_id();
        if ($sessionKey === '' && $cookieName !== '' && isset($cookies[$cookieName])) {
            $sessionKey = (string)$cookies[$cookieName];
        }
        if ($sessionKey === '') {
            $server = $request->getServerParams();
            $sessionKey = $request->getHeaderLine('User-Agent') . '|' . (string)($server['REMOTE_ADDR'] ?? 'guest');
        }

        return -1 - (int)hexdec(substr(hash('sha256', $sessionKey), 0, 7));
    }

    public function discover(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->currentUserId($request);
        $userRoleId = $this->resolveUserRoleId($userId);
        $tenantId = $this->tenantId($request);

        $queryParams = $request->getQueryParams();
        $cursor = isset($queryParams['cursor']) ? (string)$queryParams['cursor'] : null;
        $limit = isset($queryParams['limit']) ? (int)$queryParams['limit'] : 20;
        $sessionId = isset($queryParams['session_id']) ? (string)$queryParams['session_id'] : null;
        $source = isset($queryParams['source']) ? (string)$queryParams['source'] : 'all';
        $sort = isset($queryParams['sort']) ? (string)$queryParams['sort'] : 'for_you';
        if (!in_array($source, ['all', 'forum', 'blog'], true)) {
            $source = 'all';
        }
        if (!in_array($sort, ['for_you', 'latest', 'popular'], true)) {
            $sort = 'for_you';
        }

        try {
            $feed = $this->feedService->getFeed(
                $tenantId,
                $userId,
                $userRoleId,
                $cursor,
                $limit,
                $sessionId,
                $this->feedOwnerId($request, $userId),
                $source,
                $sort
            );
            return $this->jsonResponse($feed, 200, ['Cache-Control' => 'private, no-store']);
        } catch (ForbiddenException $e) {
            return $this->jsonResponse([
                'error' => 'forbidden',
                'message' => $e->getMessage(),
            ], 403);
        } catch (HttpException $e) {
            return $this->jsonResponse([
                'error' => $e->getStatusCode() === 409 ? 'feed_session_expired' : 'invalid_cursor',
                'message' => function_exists('__') ? (string)__($e->getMessage()) : $e->getMessage(),
            ], $e->getStatusCode());
        }
    }

    public function getPreferences(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = $this->tenantId($request);

        $prefs = $this->preferenceService->getPreferences($tenantId, $userId);
        return $this->jsonResponse($prefs);
    }

    public function updatePreferences(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = $this->tenantId($request);

        $body = json_decode((string)$request->getBody(), true) ?: [];
        $updated = $this->preferenceService->updatePreferences($tenantId, $userId, $body);

        return $this->jsonResponse([
            'message' => function_exists('__') ? (string)__('feeds.preferences_updated') : '',
            'preferences' => $updated,
        ]);
    }

    public function recordEvents(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->currentUserId($request);
        $tenantId = $this->tenantId($request);

        $body = json_decode((string)$request->getBody(), true) ?: [];
        $events = $body['events'] ?? [];

        $result = $this->telemetryService->recordEvents($tenantId, $userId, $events);
        return $this->jsonResponse($result);
    }

    public function feedback(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = $this->tenantId($request);

        $body = json_decode((string)$request->getBody(), true) ?: [];
        $action = (string)($body['action'] ?? '');
        $targetType = (string)($body['target_type'] ?? 'thread');
        $targetId = (int)($body['target_id'] ?? 0);

        if (!in_array($action, ['not_interested', 'mute', 'hide'], true) || $targetId <= 0) {
            return $this->jsonResponse(['error' => 'invalid_parameters'], 422);
        }

        if (!$this->preferenceService->recordFeedback($tenantId, $userId, $action, $targetType, $targetId)) {
            return $this->jsonResponse(['error' => 'invalid_parameters'], 422);
        }

        return $this->jsonResponse([
            'message' => function_exists('__') ? (string)__('feeds.feedback_recorded') : '',
        ]);
    }

    public function resetLearning(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = $this->tenantId($request);

        $this->preferenceService->resetLearning($tenantId, $userId);

        return $this->jsonResponse([
            'message' => function_exists('__') ? (string)__('feeds.learning_reset_success') : '',
        ]);
    }
}
