<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\RoleTranslation;
use App\Modules\IdentityAccess\Domain\Repository\RoleTranslationRepositoryInterface;

class DatabaseRoleTranslationRepository implements RoleTranslationRepositoryInterface
{
    private ?EntityStoreInterface $entityStore;

    public function __construct(?EntityStoreInterface $entityStore = null)
    {
        $this->entityStore = $entityStore ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
    }

    public function findByRole(int $roleId): array
    {
        if ($this->entityStore === null) {
            return [];
        }
        return $this->entityStore->findBy(RoleTranslation::class, ['role_id' => $roleId]);
    }

    public function findByRoleAndLocale(int $roleId, string $locale): ?RoleTranslation
    {
        if ($this->entityStore === null) {
            return null;
        }
        $results = $this->entityStore->findBy(RoleTranslation::class, ['role_id' => $roleId, 'locale' => $locale], [], 1);
        return $results[0] ?? null;
    }

    public function save(RoleTranslation $translation): void
    {
        $this->entityStore?->save($translation);
    }

    public function deleteByRole(int $roleId): void
    {
        $this->entityStore?->deleteWhere(RoleTranslation::class, ['role_id' => $roleId]);
    }
}
