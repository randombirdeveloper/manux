<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\ThreadPrefix;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;

class EntityManagerThreadPrefixRepository implements ThreadPrefixRepositoryInterface
{
    private EntityStoreInterface $em;

    public function __construct(
        ?EntityStoreInterface $em = null
    ) {
        $this->em = $em ?? app(EntityStoreInterface::class);
    }

    public function find(int $id): ?ThreadPrefix
    {
        $result = $this->em->find(ThreadPrefix::class, $id);
        return ($result instanceof ThreadPrefix) ? $result : null;
    }

    public function findById(int $id): ?ThreadPrefix
    {
        return $this->find($id);
    }

    public function findAll(): array
    {
        return $this->em->findAll(ThreadPrefix::class);
    }

    public function findActive(): array
    {
        return $this->findBy(['is_active' => 1]);
    }

    public function syncCategories(int $prefixId, array $categoryIds): void
    {
        $this->em->syncPivot('thread_prefix_categories', 'prefix_id', $prefixId, 'category_id', $categoryIds);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(ThreadPrefix::class, $criteria, $orderBy ?? ['order_num' => 'ASC'], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?ThreadPrefix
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
        if ($entity instanceof ThreadPrefix && $entity->id !== null) {
            $this->em->deletePivot('thread_prefix_categories', 'prefix_id', $entity->id);
            $this->em->deletePivot('thread_prefix_roles', 'prefix_id', $entity->id);
        }
        $this->em->delete($entity);
    }

    public function findBySlug(string $slug): ?ThreadPrefix
    {
        return $this->findOneBy(['slug' => $slug]);
    }

    public function findForCategory(int $categoryId, ?int $roleId = null): array
    {
        $all = $this->findBy(['is_active' => 1]);
        $matching = [];

        foreach ($all as $prefix) {
            if (!$prefix instanceof ThreadPrefix || $prefix->id === null) {
                continue;
            }
            $catIds = $this->getCategoryIds($prefix->id);
            if (!empty($catIds) && !in_array($categoryId, $catIds, true)) {
                continue;
            }

            if ($roleId !== null) {
                $roleIds = $this->getRoleIds($prefix->id);
                if (!empty($roleIds) && !in_array($roleId, $roleIds, true)) {
                    continue;
                }
            }

            $matching[] = $prefix;
        }

        return $matching;
    }

    public function saveWithRelations(ThreadPrefix $prefix, array $categoryIds = [], array $roleIds = []): void
    {
        $this->save($prefix);
        if ($prefix->id === null) {
            return;
        }

        $this->em->syncPivot('thread_prefix_categories', 'prefix_id', $prefix->id, 'category_id', $categoryIds);
        $this->em->syncPivot('thread_prefix_roles', 'prefix_id', $prefix->id, 'role_id', $roleIds);
    }

    public function getCategoryIds(int $prefixId): array
    {
        return array_map('intval', $this->em->getPivotColumn('thread_prefix_categories', 'prefix_id', $prefixId, 'category_id'));
    }

    public function getRoleIds(int $prefixId): array
    {
        return array_map('intval', $this->em->getPivotColumn('thread_prefix_roles', 'prefix_id', $prefixId, 'role_id'));
    }
}
