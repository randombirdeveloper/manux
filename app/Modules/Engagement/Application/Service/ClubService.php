<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Application\Service;

use App\Domain\Enums\ClubStatus;
use App\Modules\Engagement\Application\Port\ClubPersistencePortInterface;
use App\Modules\Engagement\Infrastructure\Persistence\DatabaseClubPersistencePort;
use InvalidArgumentException;

class ClubService
{
    private ClubPersistencePortInterface $persistencePort;

    public function __construct(?object $persistencePort = null)
    {
        if ($persistencePort instanceof ClubPersistencePortInterface) {
            $this->persistencePort = $persistencePort;
        } elseif ($persistencePort !== null) {
            $this->persistencePort = new DatabaseClubPersistencePort($persistencePort);
        } elseif (function_exists('app') && app()->has(ClubPersistencePortInterface::class)) {
            $this->persistencePort = app(ClubPersistencePortInterface::class);
        } else {
            $this->persistencePort = new DatabaseClubPersistencePort();
        }
    }

    public function listClubs(string $tenantId = 'default'): array
    {
        return $this->persistencePort->listActiveClubs($tenantId);
    }

    public function proposeClub(int $userId, string $name, string $slug, ?string $description = null, string $tenantId = 'default'): array
    {
        if ($userId <= 0) {
            throw new InvalidArgumentException('auth.unauthorized');
        }

        $pendingCount = $this->persistencePort->countPendingProposals($userId, $tenantId);
        if ($pendingCount >= 3) {
            throw new InvalidArgumentException('clubs.error.max_pending_proposals');
        }

        $clubId = $this->persistencePort->createProposalWithClub($userId, $name, $slug, $description, $tenantId);

        return [
            'id' => $clubId,
            'name' => $name,
            'slug' => $slug,
            'status' => ClubStatus::PENDING->value,
        ];
    }

    public function reviewProposal(int $adminId, int $proposalId, bool $approve, ?string $reviewNotes = null): bool
    {
        $proposal = $this->persistencePort->findProposal($proposalId);
        if (!$proposal) {
            return false;
        }

        $this->persistencePort->applyProposalDecision(
            $proposalId,
            (int)$proposal['club_id'],
            (int)$proposal['proposer_id'],
            $adminId,
            $approve,
            $reviewNotes
        );

        return true;
    }

    public function joinClub(int $userId, int $clubId): bool
    {
        if ($userId <= 0 || $clubId <= 0) {
            return false;
        }

        return $this->persistencePort->upsertMember($clubId, $userId, 'member');
    }

    public function leaveClub(int $userId, int $clubId): bool
    {
        if ($userId <= 0 || $clubId <= 0) {
            return false;
        }

        return $this->persistencePort->removeMember($clubId, $userId);
    }
}
