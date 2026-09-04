<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Domain\Repository;

use App\Domain\Entities\Badge;

interface BadgeRepositoryInterface
{
    public function find(int $id): ?Badge;

    public function findAll(): array;

    public function findActive(): array;

    public function findByMinReputation(int $reputation): array;

    public function findByUser(int $userId): array;

    public function save(object $badge): void;

    public function delete(object $badge): void;
}
