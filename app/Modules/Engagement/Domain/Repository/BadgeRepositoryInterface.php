<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Domain\Repository;

use App\Domain\Entities\Badge;
use App\Domain\Repositories\RepositoryInterface;

interface BadgeRepositoryInterface extends RepositoryInterface
{
    public function find(int $id): ?Badge;

    public function findAll(): array;

    public function findActive(): array;

    public function findByMinReputation(int $reputation): array;

    public function findByUser(int $userId): array;

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array;

    public function findOneBy(array $criteria): ?Badge;

    public function save(object $badge): void;

    public function delete(object $badge): void;
}
