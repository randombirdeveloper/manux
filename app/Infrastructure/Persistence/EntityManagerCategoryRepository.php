<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Database\EntityManager;
use App\Domain\Entities\Category;
use App\Domain\Repositories\CategoryRepositoryInterface;

class EntityManagerCategoryRepository implements CategoryRepositoryInterface
{
    public function __construct(
        private EntityManager $em
    ) {}

    public function find(int $id): ?Category
    {
        /** @var Category|null $result */
        $result = $this->em->find(Category::class, $id);
        return $result;
    }

    public function findAll(): array
    {
        return $this->em->findAll(Category::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(Category::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?Category
    {
        $results = $this->findBy($criteria, null, 1);
        return $results[0] ?? null;
    }

    public function save(object $entity): void
    {
        $this->em->save($entity);
    }

    public function delete(object $entity): void
    {
        $this->em->delete($entity);
    }

    public function findBySlug(string $slug): ?Category
    {
        return $this->findOneBy(['slug' => $slug]);
    }
}
