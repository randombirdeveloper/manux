<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\Query\Expression;
use App\Database\Query\QueryBuilder;

final class DatabaseCommunityRepository
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? (function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : new Connection());
    }

    public function createCommunity(
        string $tenantId,
        string $name,
        string $slug,
        ?string $description,
        ?string $bannerUrl,
        ?string $iconUrl,
        int $leaderId,
        string $factionType,
        int $isPrivate,
        string $createdAt
    ): int {
        $id = (new QueryBuilder($this->connection))
            ->table('sub_communities')
            ->insertGetId([
                'tenant_id' => $tenantId,
                'name' => $name,
                'slug' => $slug,
                'description' => $description,
                'banner_url' => $bannerUrl,
                'icon_url' => $iconUrl,
                'leader_id' => $leaderId,
                'faction_type' => $factionType,
                'member_count' => 1,
                'reputation_points' => 0,
                'is_private' => $isPrivate,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

        return (int)$id;
    }

    public function addMembership(string $tenantId, int $communityId, int $userId, string $role, string $joinedAt): bool
    {
        return (new QueryBuilder($this->connection))
            ->table('community_memberships')
            ->insert([
                'tenant_id' => $tenantId,
                'community_id' => $communityId,
                'user_id' => $userId,
                'role' => $role,
                'reputation_contribution' => 0,
                'joined_at' => $joinedAt,
            ]);
    }

    public function findCommunity(int $id, string $tenantId): ?array
    {
        return (new QueryBuilder($this->connection))
            ->table('sub_communities')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();
    }

    public function incrementMemberCount(int $communityId, string $tenantId, string $updatedAt): bool
    {
        $affected = (new QueryBuilder($this->connection))
            ->table('sub_communities')
            ->where('id', $communityId)
            ->where('tenant_id', $tenantId)
            ->increment('member_count', 1, ['updated_at' => $updatedAt]);

        return $affected >= 0;
    }

    public function removeMembership(int $communityId, int $userId, string $tenantId): int
    {
        return (new QueryBuilder($this->connection))
            ->table('community_memberships')
            ->where('community_id', $communityId)
            ->where('user_id', $userId)
            ->where('tenant_id', $tenantId)
            ->delete();
    }

    public function decrementMemberCount(int $communityId, string $tenantId, string $updatedAt): bool
    {
        $affected = (new QueryBuilder($this->connection))
            ->table('sub_communities')
            ->where('id', $communityId)
            ->where('tenant_id', $tenantId)
            ->update([
                'member_count' => new Expression('CASE WHEN member_count > 0 THEN member_count - 1 ELSE 0 END'),
                'updated_at' => $updatedAt,
            ]);

        return $affected >= 0;
    }

    public function logReputation(string $tenantId, int $communityId, int $userId, int $points, string $reason, string $createdAt): bool
    {
        return (new QueryBuilder($this->connection))
            ->table('faction_reputation_logs')
            ->insert([
                'tenant_id' => $tenantId,
                'community_id' => $communityId,
                'user_id' => $userId,
                'points' => $points,
                'reason' => $reason,
                'created_at' => $createdAt,
            ]);
    }

    public function addCommunityReputation(int $communityId, int $points, string $tenantId, string $updatedAt): bool
    {
        $affected = (new QueryBuilder($this->connection))
            ->table('sub_communities')
            ->where('id', $communityId)
            ->where('tenant_id', $tenantId)
            ->increment('reputation_points', $points, ['updated_at' => $updatedAt]);

        return $affected >= 0;
    }

    public function addMemberReputation(int $communityId, int $userId, int $points, string $tenantId): bool
    {
        $affected = (new QueryBuilder($this->connection))
            ->table('community_memberships')
            ->where('community_id', $communityId)
            ->where('user_id', $userId)
            ->where('tenant_id', $tenantId)
            ->increment('reputation_contribution', $points);

        return $affected >= 0;
    }

    public function listPublicCommunities(string $tenantId, int $limit, int $offset): array
    {
        return (new QueryBuilder($this->connection))
            ->table('sub_communities')
            ->where('tenant_id', $tenantId)
            ->where('is_private', 0)
            ->orderBy('reputation_points', 'DESC')
            ->orderBy('member_count', 'DESC')
            ->limit(max(1, $limit))
            ->offset(max(0, $offset))
            ->get();
    }

    public function getLeaderboardByFaction(string $factionType, string $tenantId, int $limit): array
    {
        return (new QueryBuilder($this->connection))
            ->table('sub_communities')
            ->select('id', 'name', 'slug', 'icon_url', 'faction_type', 'member_count', 'reputation_points')
            ->where('tenant_id', $tenantId)
            ->where('faction_type', $factionType)
            ->orderBy('reputation_points', 'DESC')
            ->orderBy('member_count', 'DESC')
            ->limit(max(1, $limit))
            ->get();
    }

    public function getGlobalLeaderboard(string $tenantId, int $limit): array
    {
        return (new QueryBuilder($this->connection))
            ->table('sub_communities')
            ->select('id', 'name', 'slug', 'icon_url', 'faction_type', 'member_count', 'reputation_points')
            ->where('tenant_id', $tenantId)
            ->orderBy('reputation_points', 'DESC')
            ->orderBy('member_count', 'DESC')
            ->limit(max(1, $limit))
            ->get();
    }

    public function getUserMemberships(int $userId, string $tenantId): array
    {
        return (new QueryBuilder($this->connection))
            ->table('community_memberships', 'm')
            ->join('sub_communities', 'c.id', '=', 'm.community_id', 'c')
            ->select('c.id', 'c.name', 'c.slug', 'c.icon_url', 'c.faction_type', 'm.role', 'm.reputation_contribution', 'm.joined_at')
            ->where('m.user_id', $userId)
            ->where('m.tenant_id', $tenantId)
            ->orderBy('m.joined_at', 'DESC')
            ->get();
    }

    public function findMembership(int $communityId, int $userId, string $tenantId): ?array
    {
        return (new QueryBuilder($this->connection))
            ->table('community_memberships')
            ->where('community_id', $communityId)
            ->where('user_id', $userId)
            ->where('tenant_id', $tenantId)
            ->first();
    }

    public function updateMemberRole(int $communityId, int $userId, string $newRole, string $tenantId): bool
    {
        $affected = (new QueryBuilder($this->connection))
            ->table('community_memberships')
            ->where('community_id', $communityId)
            ->where('user_id', $userId)
            ->where('tenant_id', $tenantId)
            ->update(['role' => $newRole]);

        return $affected >= 0;
    }
}
