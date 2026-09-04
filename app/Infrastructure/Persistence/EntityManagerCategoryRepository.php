<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Category;
use App\Domain\Repositories\CategoryRepositoryInterface as LegacyCategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;

class EntityManagerCategoryRepository implements CategoryRepositoryInterface, LegacyCategoryRepositoryInterface
{
    private ?EntityStoreInterface $em;

    public function __construct(
        ?EntityStoreInterface $em = null
    ) {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
    }

    public function find(int $id): ?Category
    {
        $result = $this->em?->find(Category::class, $id);
        return ($result instanceof Category) ? $result : null;
    }

    public function findAll(): array
    {
        return $this->em !== null ? $this->em->findAll(Category::class) : [];
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em !== null ? $this->em->findBy(Category::class, $criteria, $orderBy ?? [], $limit, $offset) : [];
    }

    public function findOneBy(array $criteria): ?Category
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

    public function findBySlug(string $slug): ?Category
    {
        return $this->findOneBy(['slug' => $slug]);
    }

    public function findRootCategories(): array
    {
        return $this->findBy(['parent_id' => null], ['display_order' => 'ASC']);
    }

    public function findChildren(int $parentId): array
    {
        return $this->findBy(['parent_id' => $parentId], ['display_order' => 'ASC']);
    }
}

