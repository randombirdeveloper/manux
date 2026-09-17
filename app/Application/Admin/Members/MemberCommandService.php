<?php

declare(strict_types=1);

namespace App\Application\Admin\Members;

use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;

final class MemberCommandService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly ?TransactionManagerInterface $transactionManager = null
    ) {
    }

    public function create(array $data): User
    {
        return $this->transactional(function () use ($data): User {
            $user = new User();
            $user->username = (string)($data['username'] ?? '');
            $user->email = (string)($data['email'] ?? '');
            if (!empty($data['password'])) {
                $user->password_hash = password_hash((string)$data['password'], PASSWORD_ARGON2ID);
            }
            $user->role_id = isset($data['role_id']) ? (int)$data['role_id'] : (isset($data['role']) ? (int)$data['role'] : 1);
            if (isset($data['status'])) {
                $user->setStatus($data['status']);
            }

            $this->users->save($user);
            return $user;
        });
    }

    public function update(int $id, array $data): ?User
    {
        return $this->transactional(function () use ($id, $data): ?User {
            $user = $this->users->find($id);
            if (!$user instanceof User) {
                return null;
            }

            if (isset($data['username'])) {
                $user->username = (string)$data['username'];
            }
            if (isset($data['email'])) {
                $user->email = (string)$data['email'];
            }
            if (!empty($data['password'])) {
                $user->password_hash = password_hash((string)$data['password'], PASSWORD_ARGON2ID);
            }
            if (isset($data['role_id']) || isset($data['role'])) {
                $user->role_id = (int)($data['role_id'] ?? $data['role']);
            }
            if (isset($data['status'])) {
                $user->setStatus($data['status']);
            }

            $this->users->save($user);
            return $user;
        });
    }

    public function delete(int $id): bool
    {
        return $this->transactional(function () use ($id): bool {
            $user = $this->users->find($id);
            if (!$user instanceof User) {
                return false;
            }

            $this->users->delete($user);
            return true;
        });
    }

    public function bulkAction(string $action, array $ids, int $bannedRoleId, int $memberRoleId): int
    {
        return $this->transactional(function () use ($action, $ids, $bannedRoleId, $memberRoleId): int {
            $count = 0;
            foreach ($ids as $rawId) {
                $id = (int)$rawId;
                if ($id <= 0) {
                    continue;
                }
                $user = $this->users->find($id);
                if (!$user instanceof User) {
                    continue;
                }

                if ($action === 'ban') {
                    $user->role_id = $bannedRoleId;
                    $this->users->save($user);
                    $count++;
                } elseif ($action === 'unban' || $action === 'activate') {
                    $user->role_id = $memberRoleId;
                    $this->users->save($user);
                    $count++;
                } elseif ($action === 'delete') {
                    $this->users->delete($user);
                    $count++;
                }
            }
            return $count;
        });
    }

    private function transactional(callable $callback): mixed
    {
        if ($this->transactionManager !== null) {
            return $this->transactionManager->transactional($callback);
        }
        return $callback();
    }
}
