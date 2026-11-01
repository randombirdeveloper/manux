<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Enums\ClubStatus;
use App\Modules\Engagement\Application\Port\ClubPersistencePortInterface;
use Throwable;

final class DatabaseClubPersistencePort implements ClubPersistencePortInterface
{
    private EntityStoreInterface $em;

    public function __construct(?object $em = null)
    {
        $this->em = $em instanceof EntityStoreInterface
            ? $em
            : (function_exists('app') && app()->has(EntityStoreInterface::class)
                ? app(EntityStoreInterface::class)
                : new EntityManager(new Connection()));
    }

    public function listActiveClubs(string $tenantId): array
    {
        try {
            return $this->em->query('clubs')
                ->where('tenant_id', $tenantId)
                ->where('status', ClubStatus::ACTIVE->value)
                ->orderBy('id', 'DESC')
                ->get();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function countPendingProposals(int $userId, string $tenantId): int
    {
        return $this->em->query('club_proposals')
            ->where('tenant_id', $tenantId)
            ->where('proposer_id', $userId)
            ->where('status', ClubStatus::PENDING->value)
            ->count();
    }

    public function createProposalWithClub(int $userId, string $name, string $slug, ?string $description, string $tenantId): int
    {
        $now = date('Y-m-d H:i:s');
        $clubId = (int)$this->em->query('clubs')->insertGetId([
            'tenant_id' => $tenantId,
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'leader_id' => $userId,
            'status' => ClubStatus::PENDING->value,
            'max_members' => 100,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->em->query('club_proposals')->insert([
            'tenant_id' => $tenantId,
            'proposer_id' => $userId,
            'club_id' => $clubId,
            'status' => ClubStatus::PENDING->value,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $clubId;
    }

    public function findProposal(int $proposalId): ?array
    {
        return $this->em->query('club_proposals')->where('id', $proposalId)->first();
    }

    public function applyProposalDecision(int $proposalId, int $clubId, int $proposerId, int $adminId, bool $approve, ?string $reviewNotes): void
    {
        $now = date('Y-m-d H:i:s');
        $newStatus = $approve ? ClubStatus::ACTIVE->value : ClubStatus::REJECTED->value;

        $this->em->query('club_proposals')->where('id', $proposalId)->update([
            'status' => $newStatus,
            'reviewed_by' => $adminId,
            'review_notes' => $reviewNotes,
            'reviewed_at' => $now,
            'updated_at' => $now,
        ]);

        $this->em->query('clubs')->where('id', $clubId)->update([
            'status' => $newStatus,
            'updated_at' => $now,
        ]);

        if ($approve) {
            $this->em->query('club_members')->insert([
                'club_id' => $clubId,
                'user_id' => $proposerId,
                'role' => 'leader',
                'joined_at' => $now,
            ]);
        }
    }

    public function upsertMember(int $clubId, int $userId, string $role): bool
    {
        $now = date('Y-m-d H:i:s');
        try {
            $this->em->query('club_members')->upsert([
                'club_id' => $clubId,
                'user_id' => $userId,
                'role' => $role,
                'joined_at' => $now,
            ], ['club_id', 'user_id'], ['role', 'joined_at']);
            return true;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function removeMember(int $clubId, int $userId): bool
    {
        try {
            $this->em->query('club_members')->where('club_id', $clubId)->where('user_id', $userId)->delete();
            return true;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return false;
        }
    }
}
