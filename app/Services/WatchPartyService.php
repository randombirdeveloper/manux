<?php

declare(strict_types=1);

namespace App\Services;

use App\Infrastructure\Persistence\DatabaseWatchPartyRepository;

final class WatchPartyService
{
    private DatabaseWatchPartyRepository $repository;

    public function __construct(?DatabaseWatchPartyRepository $repository = null)
    {
        $this->repository = $repository ?? (function_exists('app') && app()->has(DatabaseWatchPartyRepository::class) ? app(DatabaseWatchPartyRepository::class) : new DatabaseWatchPartyRepository());
    }

    public function createParty(int $hostId, array $data, string $tenantId = 'default'): array
    {
        $title = trim((string)($data['title'] ?? ''));
        if ($title === '') {
            throw new \InvalidArgumentException('validation.required');
        }

        $animeId = isset($data['anime_id']) ? (int)$data['anime_id'] : null;
        $episodeNumber = isset($data['episode_number']) ? max(1, (int)$data['episode_number']) : 1;
        $mediaUrl = isset($data['media_url']) ? (string)$data['media_url'] : null;
        $scheduledAt = isset($data['scheduled_at']) ? (string)$data['scheduled_at'] : null;
        $now = date('Y-m-d H:i:s');

        $partyId = $this->repository->createParty(
            $tenantId,
            $hostId,
            $animeId,
            $episodeNumber,
            $title,
            $mediaUrl,
            $scheduledAt,
            $now
        );

        $this->repository->addParticipant($tenantId, $partyId, $hostId, 1, $now);

        return [
            'id' => $partyId,
            'tenant_id' => $tenantId,
            'host_id' => $hostId,
            'anime_id' => $animeId,
            'episode_number' => $episodeNumber,
            'title' => $title,
            'media_url' => $mediaUrl,
            'current_timestamp_sec' => 0.0,
            'playback_state' => 'paused',
            'is_active' => 1,
            'created_at' => $now,
        ];
    }

    public function joinParty(int $partyId, int $userId, string $tenantId = 'default'): bool
    {
        $party = $this->repository->findParty($partyId, $tenantId);

        if ($party === null || (int)$party['is_active'] === 0) {
            throw new \InvalidArgumentException('errors.not_found');
        }

        $now = date('Y-m-d H:i:s');
        $this->repository->addParticipant($tenantId, $partyId, $userId, 0, $now);

        return true;
    }

    public function leaveParty(int $partyId, int $userId, string $tenantId = 'default'): bool
    {
        return $this->repository->removeParticipant($partyId, $userId, $tenantId);
    }

    public function syncPlaybackState(int $partyId, int $userId, string $state, float $timestampSec, string $tenantId = 'default'): array
    {
        $allowedStates = ['playing', 'paused', 'buffering'];
        if (!in_array($state, $allowedStates, true)) {
            throw new \InvalidArgumentException('validation.in');
        }

        $party = $this->repository->findParty($partyId, $tenantId);
        if ($party !== null && isset($party['host_id']) && (int)$party['host_id'] > 0 && (int)$party['host_id'] !== $userId) {
            throw new \RuntimeException('errors.forbidden');
        }

        $now = date('Y-m-d H:i:s');
        $this->repository->updatePlaybackState($partyId, $state, $timestampSec, $tenantId, $now);
        $this->repository->updateHeartbeat($partyId, $userId, $tenantId, $now);

        return [
            'party_id' => $partyId,
            'playback_state' => $state,
            'current_timestamp_sec' => max(0.0, $timestampSec),
            'synced_by' => $userId,
            'synced_at' => $now,
        ];
    }

    public function sendChatMessage(int $partyId, int $userId, string $message, ?float $timestampSec = null, string $tenantId = 'default'): array
    {
        $message = trim($message);
        if ($message === '') {
            throw new \InvalidArgumentException('validation.required');
        }

        $now = date('Y-m-d H:i:s');
        $id = $this->repository->insertChatMessage($tenantId, $partyId, $userId, $message, $timestampSec, $now);

        return [
            'id' => $id,
            'party_id' => $partyId,
            'user_id' => $userId,
            'message' => $message,
            'timestamp_sec' => $timestampSec,
            'created_at' => $now,
        ];
    }

    public function getPartyState(int $partyId, string $tenantId = 'default'): ?array
    {
        $party = $this->repository->findParty($partyId, $tenantId);

        if ($party === null) {
            return null;
        }

        $party['participant_count'] = $this->repository->getParticipantCount($partyId, $tenantId);
        return $party;
    }

    public function getPartyMessages(int $partyId, string $tenantId = 'default', int $limit = 50): array
    {
        return $this->repository->getPartyMessages($partyId, $tenantId, $limit);
    }

    public function listActiveParties(string $tenantId = 'default', int $limit = 20): array
    {
        return $this->repository->listActiveParties($tenantId, $limit);
    }
}
