<?php

declare(strict_types=1);

namespace App\Application\Admin\Members;

use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;

final class MemberQueryService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly RoleRepositoryInterface $roles
    ) {
    }

    public function getPaginatedMembers(int $page, int $perPage, array $filters = []): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $total = $this->users->count($filters);
        $members = $this->users->findBy($filters, ['id' => 'DESC'], $perPage, $offset);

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
        $user = $this->users->find($id);
        return $user instanceof User ? $user : null;
    }

    public function getRolesMap(): array
    {
        $roles = $this->roles->findAll();
        $map = [];
        foreach ($roles as $role) {
            if ($role instanceof Role && $role->id !== null) {
                $map[$role->id] = $role;
            }
        }
        return $map;
    }

    public function getAllRoles(): array
    {
        return $this->roles->findAll();
    }

    public function getStats(int $totalMembers): array
    {
        $bannedMembers = $this->users->count(['role_id' => Role::ROLE_BANNED]);
        $activeMembers = (int)max(0, $totalMembers - $bannedMembers);
        $adminMembers = $this->users->count(['role_id' => Role::ROLE_SUPER_ADMIN])
            + $this->users->count(['role_id' => Role::ROLE_ADMIN]);

        return [
            'total' => $totalMembers,
            'active' => $activeMembers,
            'banned' => $bannedMembers,
            'admins' => $adminMembers,
        ];
    }

    public function getDefaultRoleId(): int
    {
        $defaultRole = $this->roles->findOneBy(['is_default' => true])
            ?? $this->roles->findByCode('member');
        return ($defaultRole instanceof Role && $defaultRole->id !== null) ? (int)$defaultRole->id : 5;
    }

    public function getBannedRoleId(): int
    {
        $bannedRole = $this->roles->findByCode('banned')
            ?? $this->roles->findOneBy(['slug' => 'banned']);
        return ($bannedRole instanceof Role && $bannedRole->id !== null) ? (int)$bannedRole->id : Role::ROLE_BANNED;
    }

    public function getMemberRoleId(): int
    {
        $memberRole = $this->roles->findByCode('member')
            ?? $this->roles->findOneBy(['slug' => 'member']);
        return ($memberRole instanceof Role && $memberRole->id !== null) ? (int)$memberRole->id : Role::ROLE_MEMBER;
    }
}
