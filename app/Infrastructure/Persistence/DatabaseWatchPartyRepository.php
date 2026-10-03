<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\Query\QueryBuilder;

final class DatabaseWatchPartyRepository
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? (function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : new Connection());
    }

    public function createParty(
        string $tenantId,
        int $hostId,
        ?int $animeId,
        int $episodeNumber,
        string $title,
        ?string $mediaUrl,
        ?string $scheduledAt,
        string $createdAt
    ): int {
        $id = (new QueryBuilder($this->connection))
            ->table('watch_parties')
            ->insertGetId([
                'tenant_id' => $tenantId,
                'host_id' => $hostId,
                'anime_id' => $animeId,
                'episode_number' => $episodeNumber,
                'title' => $title,
                'media_url' => $mediaUrl,
                'current_timestamp_sec' => 0.0,
                'playback_state' => 'paused',
                'scheduled_at' => $scheduledAt,
                'is_active' => 1,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

        return (int)$id;
    }

    public function addParticipant(string $tenantId, int $partyId, int $userId, int $isHost, string $joinedAt): bool
    {
        return (new QueryBuilder($this->connection))
            ->table('watch_party_participants')
            ->insert([
                'tenant_id' => $tenantId,
                'party_id' => $partyId,
                'user_id' => $userId,
                'is_host' => $isHost,
                'joined_at' => $joinedAt,
                'last_heartbeat_at' => $joinedAt,
            ]);
    }

    public function findParty(int $id, string $tenantId): ?array
    {
        $row = (new QueryBuilder($this->connection))
            ->table('watch_parties')
            ->where('id', '=', $id)
            ->where('tenant_id', '=', $tenantId)
            ->first();

        return is_array($row) ? $row : null;
    }

    public function removeParticipant(int $partyId, int $userId, string $tenantId): bool
    {
        return (new QueryBuilder($this->connection))
            ->table('watch_party_participants')
            ->where('party_id', '=', $partyId)
            ->where('user_id', '=', $userId)
            ->where('tenant_id', '=', $tenantId)
            ->delete() > 0;
    }

    public function updatePlaybackState(int $partyId, string $state, float $timestampSec, string $tenantId, string $updatedAt): bool
    {
        return (new QueryBuilder($this->connection))
            ->table('watch_parties')
            ->where('id', '=', $partyId)
            ->where('tenant_id', '=', $tenantId)
            ->update([
                'playback_state' => $state,
                'current_timestamp_sec' => max(0.0, $timestampSec),
                'updated_at' => $updatedAt,
            ]) >= 0;
    }

    public function updateHeartbeat(int $partyId, int $userId, string $tenantId, string $heartbeat): bool
    {
        return (new QueryBuilder($this->connection))
            ->table('watch_party_participants')
            ->where('party_id', '=', $partyId)
            ->where('user_id', '=', $userId)
            ->where('tenant_id', '=', $tenantId)
            ->update([
                'last_heartbeat_at' => $heartbeat,
            ]) >= 0;
    }

    public function insertChatMessage(string $tenantId, int $partyId, int $userId, string $message, ?float $timestampSec, string $createdAt): int
    {
        $id = (new QueryBuilder($this->connection))
            ->table('watch_party_chat')
            ->insertGetId([
                'tenant_id' => $tenantId,
                'party_id' => $partyId,
                'user_id' => $userId,
                'message' => $message,
                'timestamp_sec' => $timestampSec,
                'created_at' => $createdAt,
            ]);

        return (int)$id;
    }

    public function getParticipantCount(int $partyId, string $tenantId): int
    {
        return (new QueryBuilder($this->connection))
            ->table('watch_party_participants')
            ->where('party_id', '=', $partyId)
            ->where('tenant_id', '=', $tenantId)
            ->count();
    }

    public function getPartyMessages(int $partyId, string $tenantId, int $limit): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('watch_party_chat')
            ->where('party_id', '=', $partyId)
            ->where('tenant_id', '=', $tenantId)
            ->orderBy('created_at', 'asc')
            ->limit($limit)
            ->get();

        return is_array($rows) ? $rows : [];
    }

    public function listActiveParties(string $tenantId, int $limit): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('watch_parties')
            ->where('tenant_id', '=', $tenantId)
            ->where('is_active', '=', 1)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        return is_array($rows) ? $rows : [];
    }
}
