<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Application\Service;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Enums\ClubStatus;
use InvalidArgumentException;

class ClubService
{
    private EntityManager $em;

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityManager::class)
            ? app(EntityManager::class)
            : new EntityManager(new Connection()));
    }

    public function listClubs(string $tenantId = 'default'): array
    {
        try {
            $rows = $this->em->query('clubs')
                ->where('tenant_id', $tenantId)
                ->where('status', ClubStatus::ACTIVE->value)
                ->orderBy('id', 'DESC')
                ->get();

            return is_array($rows) ? $rows : [];
        } catch (\Throwable) {
            return [];
        }
    }

    public function proposeClub(int $userId, string $name, string $slug, ?string $description = null, string $tenantId = 'default'): array
    {
        if ($userId <= 0) {
            throw new InvalidArgumentException('auth.unauthorized');
        }

        $pendingCount = $this->em->query('club_proposals')
            ->where('tenant_id', $tenantId)
            ->where('proposer_id', $userId)
            ->where('status', ClubStatus::PENDING->value)
            ->count();

        if ($pendingCount >= 3) {
            throw new InvalidArgumentException('clubs.error.max_pending_proposals');
        }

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

        return [
            'id' => $clubId,
            'name' => $name,
            'slug' => $slug,
            'status' => ClubStatus::PENDING->value,
        ];
    }

    public function reviewProposal(int $adminId, int $proposalId, bool $approve, ?string $reviewNotes = null): bool
    {
        $proposal = $this->em->query('club_proposals')->where('id', $proposalId)->first();
        if (!$proposal) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $newStatus = $approve ? ClubStatus::ACTIVE->value : ClubStatus::REJECTED->value;

        $this->em->query('club_proposals')->where('id', $proposalId)->update([
            'status' => $newStatus,
            'reviewed_by' => $adminId,
            'review_notes' => $reviewNotes,
            'reviewed_at' => $now,
            'updated_at' => $now,
        ]);

        $this->em->query('clubs')->where('id', (int)$proposal['club_id'])->update([
            'status' => $newStatus,
            'updated_at' => $now,
        ]);

        if ($approve) {
            $this->em->query('club_members')->insert([
                'club_id' => (int)$proposal['club_id'],
                'user_id' => (int)$proposal['proposer_id'],
                'role' => 'leader',
                'joined_at' => $now,
            ]);
        }

        return true;
    }

    public function joinClub(int $userId, int $clubId): bool
    {
        if ($userId <= 0 || $clubId <= 0) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        try {
            $this->em->query('club_members')->upsert([
                'club_id' => $clubId,
                'user_id' => $userId,
                'role' => 'member',
                'joined_at' => $now,
            ], ['club_id', 'user_id'], ['role', 'joined_at']);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function leaveClub(int $userId, int $clubId): bool
    {
        if ($userId <= 0 || $clubId <= 0) {
            return false;
        }

        try {
            $this->em->query('club_members')->where('club_id', $clubId)->where('user_id', $userId)->delete();
            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
