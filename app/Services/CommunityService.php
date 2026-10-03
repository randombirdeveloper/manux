<?php

declare(strict_types=1);

namespace App\Services;

use App\Infrastructure\Persistence\DatabaseCommunityRepository;

final class CommunityService
{
    private DatabaseCommunityRepository $repository;

    public function __construct(?DatabaseCommunityRepository $repository = null)
    {
        $this->repository = $repository ?? (function_exists('app') && app()->has(DatabaseCommunityRepository::class) ? app(DatabaseCommunityRepository::class) : new DatabaseCommunityRepository());
    }

    public function createCommunity(int $leaderId, array $data, string $tenantId = 'default'): array
    {
        $name = trim((string)($data['name'] ?? ''));
        $slug = trim((string)($data['slug'] ?? ''));

        if ($name === '' || $slug === '') {
            throw new \InvalidArgumentException('validation.required');
        }

        $description = isset($data['description']) ? (string)$data['description'] : null;
        $bannerUrl = isset($data['banner_url']) ? (string)$data['banner_url'] : null;
        $iconUrl = isset($data['icon_url']) ? (string)$data['icon_url'] : null;
        $factionType = trim((string)($data['faction_type'] ?? 'general'));
        $isPrivate = !empty($data['is_private']) ? 1 : 0;
        $now = date('Y-m-d H:i:s');

        $communityId = $this->repository->createCommunity(
            $tenantId,
            $name,
            $slug,
            $description,
            $bannerUrl,
            $iconUrl,
            $leaderId,
            $factionType,
            $isPrivate,
            $now
        );

        $this->repository->addMembership($tenantId, $communityId, $leaderId, 'leader', $now);

        return [
            'id' => $communityId,
            'tenant_id' => $tenantId,
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'leader_id' => $leaderId,
            'faction_type' => $factionType,
            'member_count' => 1,
            'reputation_points' => 0,
            'is_private' => $isPrivate,
            'created_at' => $now,
        ];
    }

    public function joinCommunity(int $userId, int $communityId, string $tenantId = 'default'): bool
    {
        $comm = $this->repository->findCommunity($communityId, $tenantId);

        if ($comm === null) {
            throw new \InvalidArgumentException('errors.not_found');
        }

        $now = date('Y-m-d H:i:s');
        $this->repository->addMembership($tenantId, $communityId, $userId, 'member', $now);
        $this->repository->incrementMemberCount($communityId, $tenantId, $now);

        return true;
    }

    public function leaveCommunity(int $userId, int $communityId, string $tenantId = 'default'): bool
    {
        $deleted = $this->repository->removeMembership($communityId, $userId, $tenantId);

        if ($deleted > 0) {
            $now = date('Y-m-d H:i:s');
            $this->repository->decrementMemberCount($communityId, $tenantId, $now);
            return true;
        }

        return false;
    }

    public function awardReputation(int $communityId, int $userId, int $points, string $reason, string $tenantId = 'default'): array
    {
        $now = date('Y-m-d H:i:s');
        $this->repository->logReputation($tenantId, $communityId, $userId, $points, $reason, $now);
        $this->repository->addCommunityReputation($communityId, $points, $tenantId, $now);
        $this->repository->addMemberReputation($communityId, $userId, $points, $tenantId);

        return [
            'community_id' => $communityId,
            'user_id' => $userId,
            'points_awarded' => $points,
            'reason' => $reason,
        ];
    }

    public function getCommunity(int $communityId, string $tenantId = 'default'): ?array
    {
        return $this->repository->findCommunity($communityId, $tenantId);
    }

    public function listCommunities(string $tenantId = 'default', int $limit = 20, int $offset = 0): array
    {
        return $this->repository->listPublicCommunities($tenantId, $limit, $offset);
    }

    public function getLeaderboard(?string $factionType = null, string $tenantId = 'default', int $limit = 20): array
    {
        if ($factionType !== null && $factionType !== '') {
            return $this->repository->getLeaderboardByFaction($factionType, $tenantId, $limit);
        }

        return $this->repository->getGlobalLeaderboard($tenantId, $limit);
    }

    public function getUserMemberships(int $userId, string $tenantId = 'default'): array
    {
        return $this->repository->getUserMemberships($userId, $tenantId);
    }

    public function changeMemberRole(int $requesterId, int $communityId, int $targetUserId, string $newRole, string $tenantId = 'default'): bool
    {
        $allowedRoles = ['leader', 'moderator', 'member'];
        if (!in_array($newRole, $allowedRoles, true)) {
            throw new \InvalidArgumentException('validation.invalid_role');
        }

        $community = $this->repository->findCommunity($communityId, $tenantId);
        if ($community === null) {
            throw new \InvalidArgumentException('errors.not_found');
        }

        if ((int)$community['leader_id'] !== $requesterId) {
            throw new \InvalidArgumentException('errors.forbidden');
        }

        $membership = $this->repository->findMembership($communityId, $targetUserId, $tenantId);
        if ($membership === null) {
            throw new \InvalidArgumentException('errors.not_found');
        }

        return $this->repository->updateMemberRole($communityId, $targetUserId, $newRole, $tenantId);
    }
}
