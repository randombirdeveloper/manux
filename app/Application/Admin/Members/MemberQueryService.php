<?php

declare(strict_types=1);

namespace App\Application\Admin\Members;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;

final class MemberQueryService
{
    public function __construct(
        private readonly EntityStoreInterface $entities
    ) {}

    public function getPaginatedMembers(int $page, int $perPage, array $filters = []): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $total = $this->entities->count(User::class, $filters);
        $members = $this->entities->findBy(User::class, $filters, ['id' => 'DESC'], $perPage, $offset);

        return [
            'items' => $members,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => max(1, (int)ceil($total / max(1, $perPage))),
        ];
    }

    public function getMemberById(int $id): ?User
    {
        $user = $this->entities->find(User::class, $id);
        return $user instanceof User ? $user : null;
    }

    public function getRolesMap(): array
    {
        $roles = $this->entities->findAll(Role::class);
        $map = [];
        foreach ($roles as $role) {
            if ($role instanceof Role) {
                $map[$role->id] = $role;
            }
        }
        return $map;
    }

    public function getAllRoles(): array
    {
        return $this->entities->findAll(Role::class);
    }

    public function getStats(int $totalMembers): array
    {
        $bannedMembers = $this->entities->count(User::class, ['role_id' => Role::ROLE_BANNED]);
        $activeMembers = (int)max(0, $totalMembers - $bannedMembers);
        $adminMembers = $this->entities->count(User::class, ['role_id' => Role::ROLE_SUPER_ADMIN])
            + $this->entities->count(User::class, ['role_id' => Role::ROLE_ADMIN]);

        return [
            'total' => $totalMembers,
            'active' => $activeMembers,
            'banned' => $bannedMembers,
            'admins' => $adminMembers,
        ];
    }

    public function getDefaultRoleId(): int
    {
        $defaultRole = $this->entities->findOneBy(Role::class, ['is_default' => true])
            ?? $this->entities->findOneBy(Role::class, ['code' => 'member']);
        return ($defaultRole instanceof Role && $defaultRole->id !== null) ? (int)$defaultRole->id : 5;
    }

    public function getBannedRoleId(): int
    {
        $bannedRole = $this->entities->findOneBy(Role::class, ['code' => 'banned'])
            ?? $this->entities->findOneBy(Role::class, ['slug' => 'banned']);
        return ($bannedRole instanceof Role && $bannedRole->id !== null) ? (int)$bannedRole->id : Role::ROLE_BANNED;
    }

    public function getMemberRoleId(): int
    {
        $memberRole = $this->entities->findOneBy(Role::class, ['code' => 'member'])
            ?? $this->entities->findOneBy(Role::class, ['slug' => 'member']);
        return ($memberRole instanceof Role && $memberRole->id !== null) ? (int)$memberRole->id : Role::ROLE_MEMBER;
    }
}
