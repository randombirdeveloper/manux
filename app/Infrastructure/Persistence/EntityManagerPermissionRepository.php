<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Permission;
use App\Domain\Entities\RolePermission;
use App\Modules\IdentityAccess\Domain\Repository\PermissionRepositoryInterface;

class EntityManagerPermissionRepository implements PermissionRepositoryInterface
{
    public function __construct(
        private EntityStoreInterface $em
    ) {
    }

    public function find(int $id): ?Permission
    {
        $result = $this->em->find(Permission::class, $id);
        return ($result instanceof Permission) ? $result : null;
    }

    public function findAll(): array
    {
        return $this->em->findAll(Permission::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(Permission::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?Permission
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

    public function findBySlug(string $slug): ?Permission
    {
        return $this->findOneBy(['slug' => $slug]);
    }

    public function findByName(string $name): ?Permission
    {
        return $this->findOneBy(['name' => $name]);
    }

    public function findByRole(int $roleId): array
    {
        $rolePermissions = $this->em->findBy(RolePermission::class, ['role_id' => $roleId]);
        $permissions = [];
        foreach ($rolePermissions as $rp) {
            $perm = $this->find((int)$rp->permission_id);
            if ($perm !== null) {
                $permissions[] = $perm;
            }
        }
        return $permissions;
    }
}
