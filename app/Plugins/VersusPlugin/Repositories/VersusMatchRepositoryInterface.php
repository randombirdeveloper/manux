<?php

declare(strict_types=1);

namespace App\Plugins\VersusPlugin\Repositories;

interface VersusMatchRepositoryInterface
{
    public function findById(int $id, string $tenantId = 'default'): ?array;

    public function createMatch(array $data): int;

    public function updateMatch(int $id, array $data, string $tenantId = 'default'): bool;

    public function vote(int $matchId, int $userId, int $choice): bool;

    public function getUserVote(int $matchId, int $userId): ?int;
}
