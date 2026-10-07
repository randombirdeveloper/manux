<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\CategoryModerator;
use App\Domain\Repositories\CategoryModeratorRepositoryInterface;

class EntityManagerCategoryModeratorRepository implements CategoryModeratorRepositoryInterface
{
    public function __construct(
        private EntityStoreInterface $em
    ) {
    }

    public function find(int $id): ?object
    {
        return $this->em->find(CategoryModerator::class, $id);
    }

    public function findAll(): array
    {
        return $this->em->findAll(CategoryModerator::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(CategoryModerator::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?object
    {
        $res = $this->findBy($criteria, null, 1);
        return $res[0] ?? null;
    }

    public function save(object $entity): void
    {
        $this->em->save($entity);
    }

    public function delete(object $entity): void
    {
        $this->em->delete($entity);
    }

    public function deleteById(int $id): bool
    {
        $found = $this->find($id);
        if ($found instanceof CategoryModerator) {
            $this->em->delete($found);
            return true;
        }
        return false;
    }

    public function findByUser(int $userId): array
    {
        return $this->findBy(['user_id' => $userId]);
    }

    public function findByCategory(int $categoryId): array
    {
        return $this->findBy(['category_id' => $categoryId]);
    }

    public function findByUserAndCategory(int $userId, int $categoryId): ?CategoryModerator
    {
        $mod = $this->findOneBy(['user_id' => $userId, 'category_id' => $categoryId]);
        return $mod instanceof CategoryModerator ? $mod : null;
    }
}
