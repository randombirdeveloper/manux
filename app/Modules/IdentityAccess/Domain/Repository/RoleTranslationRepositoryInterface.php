<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Domain\Repository;

use App\Domain\Entities\RoleTranslation;

interface RoleTranslationRepositoryInterface
{
    public function findByRole(int $roleId): array;

    public function findByRoleAndLocale(int $roleId, string $locale): ?RoleTranslation;

    public function save(RoleTranslation $translation): void;

    public function deleteByRole(int $roleId): void;
}
