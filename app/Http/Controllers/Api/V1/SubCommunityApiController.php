<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Auth\RbacEngine;
use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Services\CommunityService;
use App\Http\Psr7Response;
use Psr\Http\Message\ServerRequestInterface;

final class SubCommunityApiController extends ApiController
{
    private CommunityService $communityService;
    private UserRepositoryInterface $users;
    private RbacEngine $rbac;

    public function __construct(
        ?CommunityService $communityService = null,
        ?UserRepositoryInterface $users = null,
        ?RbacEngine $rbac = null
    ) {
        parent::__construct();
        $this->communityService = $communityService ?? (function_exists('app') && app()->has(CommunityService::class) ? app(CommunityService::class) : new CommunityService());
        $this->users = $users ?? (function_exists('app') && app()->has(UserRepositoryInterface::class) ? app(UserRepositoryInterface::class) : app(\App\Domain\Repositories\UserRepositoryInterface::class));
        $this->rbac = $rbac ?? (function_exists('app') && app()->has(RbacEngine::class) ? app(RbacEngine::class) : new RbacEngine());
    }

    public function index(ServerRequestInterface $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $params = $request->getQueryParams();
        $limit = isset($params['limit']) ? max(1, min(100, (int)$params['limit'])) : 20;
        $offset = isset($params['offset']) ? max(0, (int)$params['offset']) : 0;

        $communities = $this->communityService->listCommunities($tenantId, $limit, $offset);
        return $this->jsonResponse([
            'communities' => $communities,
        ]);
    }

    public function show(ServerRequestInterface $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($request->getAttribute('id') ?? 0);

        if ($id <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        $community = $this->communityService->getCommunity($id, $tenantId);
        if ($community === null) {
            return $this->jsonError('errors.not_found', 404);
        }

        return $this->jsonResponse([
            'community' => $community,
        ]);
    }

    public function create(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = (array)$request->getParsedBody();

        $name = trim((string)($body['name'] ?? ''));
        $slug = trim((string)($body['slug'] ?? ''));

        if ($name === '' || $slug === '') {
            return $this->jsonError('validation.required', 422);
        }

        try {
            $community = $this->communityService->createCommunity($userId, $body, $tenantId);
            return $this->jsonResponse([
                'message' => 'communities.created_success',
                'community' => $community,
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function join(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($request->getAttribute('id') ?? 0);
        $body = (array)$request->getParsedBody();

        if ($id <= 0) {
            $id = (int)($body['community_id'] ?? 0);
        }

        if ($id <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        try {
            $this->communityService->joinCommunity($userId, $id, $tenantId);
            return $this->jsonResponse([
                'message' => 'communities.joined_success',
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function leave(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($request->getAttribute('id') ?? 0);
        $body = (array)$request->getParsedBody();

        if ($id <= 0) {
            $id = (int)($body['community_id'] ?? 0);
        }

        if ($id <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        $success = $this->communityService->leaveCommunity($userId, $id, $tenantId);
        if (!$success) {
            return $this->jsonError('errors.not_found', 404);
        }

        return $this->jsonResponse([
            'message' => 'communities.left_success',
        ]);
    }

    public function awardReputation(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $user = $this->users->find($userId);
        if (!$user instanceof User || !$this->rbac->roleHasPermission((int)$user->role_id, 'communities.reputation.manage')) {
            return $this->jsonError('errors.forbidden', 403);
        }
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($request->getAttribute('id') ?? 0);
        $body = (array)$request->getParsedBody();

        if ($id <= 0) {
            $id = (int)($body['community_id'] ?? 0);
        }

        $targetUserId = (int)($body['user_id'] ?? 0);
        $points = (int)($body['points'] ?? 0);
        $reason = trim((string)($body['reason'] ?? ''));

        if ($id <= 0 || $targetUserId <= 0 || $points <= 0 || $reason === '') {
            return $this->jsonError('validation.required', 422);
        }

        $log = $this->communityService->awardReputation($id, $targetUserId, $points, $reason, $tenantId);
        return $this->jsonResponse([
            'message' => 'communities.reputation_awarded',
            'log' => $log,
        ]);
    }

    public function leaderboard(ServerRequestInterface $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $params = $request->getQueryParams();
        $factionType = isset($params['faction_type']) ? (string)$params['faction_type'] : null;
        $limit = isset($params['limit']) ? max(1, min(100, (int)$params['limit'])) : 20;

        $leaderboard = $this->communityService->getLeaderboard($factionType, $tenantId, $limit);
        return $this->jsonResponse([
            'leaderboard' => $leaderboard,
        ]);
    }

    public function myCommunities(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        $memberships = $this->communityService->getUserMemberships($userId, $tenantId);
        return $this->jsonResponse([
            'memberships' => $memberships,
        ]);
    }

    public function updateRole(ServerRequestInterface $request): Psr7Response
    {
        $requesterId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $communityId = (int)($request->getAttribute('id') ?? 0);
        $targetUserId = (int)($request->getAttribute('target_user_id') ?? 0);
        $body = (array)$request->getParsedBody();

        if ($communityId <= 0) {
            $communityId = (int)($body['community_id'] ?? 0);
        }
        if ($targetUserId <= 0) {
            $targetUserId = (int)($body['user_id'] ?? 0);
        }

        if ($communityId <= 0 || $targetUserId <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        $newRole = trim((string)($body['role'] ?? ''));
        if ($newRole === '') {
            return $this->jsonError('validation.required', 422);
        }

        try {
            $this->communityService->changeMemberRole($requesterId, $communityId, $targetUserId, $newRole, $tenantId);
            return $this->jsonResponse([
                'message' => 'communities.role_updated_success',
            ]);
        } catch (\InvalidArgumentException $e) {
            $statusCode = $e->getMessage() === 'errors.forbidden' ? 403 : ($e->getMessage() === 'errors.not_found' ? 404 : 422);
            return $this->jsonError($e->getMessage(), $statusCode);
        }
    }
}
