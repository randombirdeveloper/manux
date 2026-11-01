<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Application\Port;

interface ClubPersistencePortInterface
{
    public function listActiveClubs(string $tenantId): array;

    public function countPendingProposals(int $userId, string $tenantId): int;

    public function createProposalWithClub(int $userId, string $name, string $slug, ?string $description, string $tenantId): int;

    public function findProposal(int $proposalId): ?array;

    public function applyProposalDecision(int $proposalId, int $clubId, int $proposerId, int $adminId, bool $approve, ?string $reviewNotes): void;

    public function upsertMember(int $clubId, int $userId, string $role): bool;

    public function removeMember(int $clubId, int $userId): bool;
}
