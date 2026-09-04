<?php

declare(strict_types=1);

namespace App\Modules\Forum\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\CategoryRoleAccess;
use App\Domain\Repositories\CategoryAccessRepositoryInterface as LegacyCategoryAccessRepositoryInterface;
use App\Modules\Forum\Domain\Repository\CategoryAccessRepositoryInterface;

class DatabaseCategoryAccessRepository implements CategoryAccessRepositoryInterface, LegacyCategoryAccessRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(?EntityStoreInterface $entityStore = null)
    {
        $this->entityStore = $entityStore ?? app(EntityStoreInterface::class);
    }

    public function findAll(): array
    {
        return $this->entityStore->findAll(CategoryRoleAccess::class);
    }

    public function findRolesForCategory(int $categoryId): array
    {
        $records = $this->entityStore->findBy(CategoryRoleAccess::class, ['category_id' => $categoryId]);
        return array_values(array_unique(array_map(static fn (CategoryRoleAccess $c): string => $c->role, $records)));
    }

    public function canAccess(int $categoryId, int $roleId): bool
    {
        return $this->entityStore->exists(CategoryRoleAccess::class, [
            'category_id' => $categoryId,
            '$or' => [
                ['role' => (string)$roleId],
                ['role' => $roleId],
            ],
        ]);
    }

    public function grant(int $categoryId, int $roleId): void
    {
        if ($this->canAccess($categoryId, $roleId)) {
            return;
        }
        $access = new CategoryRoleAccess();
        $access->category_id = $categoryId;
        $access->role = (string)$roleId;
        $access->created_at = date('Y-m-d H:i:s');
        $this->entityStore->save($access);
    }

    public function revoke(int $categoryId, int $roleId): void
    {
        $this->entityStore->deleteWhere(CategoryRoleAccess::class, [
            'category_id' => $categoryId,
            '$or' => [
                ['role' => (string)$roleId],
                ['role' => $roleId],
            ],
        ]);
    }

    public function syncRoles(int $categoryId, array $roles): void
    {
        $this->entityStore->deleteWhere(CategoryRoleAccess::class, [
            'category_id' => $categoryId,
        ]);

        foreach (array_unique(array_map(static fn (mixed $role): string => trim((string)$role), $roles)) as $role) {
            if ($role === '') {
                continue;
            }
            $access = new CategoryRoleAccess();
            $access->category_id = $categoryId;
            $access->role = $role;
            $access->created_at = date('Y-m-d H:i:s');
            $this->entityStore->save($access);
        }
    }
}
