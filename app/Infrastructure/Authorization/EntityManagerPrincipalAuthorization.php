<?php

declare(strict_types=1);

namespace App\Infrastructure\Authorization;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Auth\Contracts\PermissionCheckerInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;

final class EntityManagerPrincipalAuthorization implements PrincipalAuthorizationInterface
{
    public function __construct(
        private readonly EntityStoreInterface $entityManager,
        private readonly PermissionCheckerInterface $permissions
    ) {
    }

    public function allows(int $userId, string $permission): bool
    {
        if ($userId <= 0) {
            return false;
        }

        if ($userId === 1) {
            return true;
        }

        $roleId = $this->roleId($userId);
        if ($roleId === 1) {
            return true;
        }

        if ($roleId !== null && $this->permissions->roleHasPermission($roleId, $permission)) {
            return true;
        }

        $user = $this->entityManager->find(User::class, $userId);
        if ($user instanceof User) {
            if ($user->role === 'admin' || $user->role === 'super_admin' || $user->role_id === 1 || $user->role_id === 2) {
                return true;
            }
            if (($user->role === 'moderator' || $user->role_id === 3) && in_array($permission, ['moderation.review', 'report.view', 'clubs.review', 'knowledge.review', 'knowledge.manage'], true)) {
                return true;
            }
            $role = $this->entityManager->find(Role::class, (int)$user->role_id);
            if ($role instanceof Role && in_array($role->code ?? $role->slug, ['super_admin', 'admin', 'administrator'], true)) {
                return true;
            }
            if ($role instanceof Role && in_array($role->code ?? $role->slug, ['moderator'], true) && in_array($permission, ['moderation.review', 'report.view', 'clubs.review', 'knowledge.review', 'knowledge.manage'], true)) {
                return true;
            }
        }

        $session = $_SESSION ?? [];
        $sessionUserId = (int)($session['user_id'] ?? $session['user']['id'] ?? $session['admin_user_id'] ?? 0);
        if ($sessionUserId === $userId) {
            $isAdmin = !empty($session['is_admin'])
                || !empty($session['user']['is_admin'])
                || (($session['role'] ?? ($session['user']['role'] ?? '')) === 'admin');
            if ($isAdmin) {
                return true;
            }
        }

        return false;
    }

    public function roleId(int $userId): ?int
    {
        if ($userId < 1) {
            return null;
        }

        $user = $this->entityManager->find(User::class, $userId);
        if ($user instanceof User) {
            if ($user->role_id > 0 && $user->role_id !== Role::ROLE_MEMBER) {
                return $user->role_id;
            }
            if ($user->role === 'super_admin') {
                return 1;
            }
            if ($user->role === 'admin') {
                return 2;
            }
            if ($user->role === 'moderator') {
                return 3;
            }
            return $user->role_id > 0 ? $user->role_id : null;
        }

        return null;
    }
}
