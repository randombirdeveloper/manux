<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Badge;
use App\Domain\Entities\UserBadge;
use App\Modules\Engagement\Domain\Repository\BadgeRepositoryInterface;

class EntityManagerBadgeRepository implements BadgeRepositoryInterface
{
    public function __construct(
        private ?EntityStoreInterface $em = null
    ) {
        if ($this->em === null && function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->em = app(EntityStoreInterface::class);
        }
    }

    public function find(int $id): ?Badge
    {
        $result = $this->em?->find(Badge::class, $id);
        return ($result instanceof Badge) ? $result : null;
    }

    public function findAll(): array
    {
        return $this->em !== null ? $this->em->findAll(Badge::class) : [];
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em !== null ? $this->em->findBy(Badge::class, $criteria, $orderBy ?? [], $limit, $offset) : [];
    }

    public function findOneBy(array $criteria): ?Badge
    {
        $results = $this->findBy($criteria, null, 1);
        return $results[0] ?? null;
    }

    public function save(object $entity): void
    {
        $this->em?->save($entity);
    }

    public function delete(object $entity): void
    {
        $this->em?->delete($entity);
    }

    public function findActive(): array
    {
        return $this->findBy(['is_active' => true]);
    }

    public function findByMinReputation(int $reputation): array
    {
        $all = $this->findAll();
        return array_values(array_filter($all, static fn (Badge $b): bool => !empty($b->is_active) && $b->min_reputation <= $reputation));
    }

    public function findByUser(int $userId): array
    {
        $userBadges = $this->em->findBy(UserBadge::class, ['user_id' => $userId]);
        $badges = [];
        foreach ($userBadges as $ub) {
            $badge = $this->find((int)$ub->badge_id);
            if ($badge !== null) {
                $badges[] = $badge;
            }
        }
        return $badges;
    }
}
