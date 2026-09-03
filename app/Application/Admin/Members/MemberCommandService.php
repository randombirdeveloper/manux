<?php

declare(strict_types=1);

namespace App\Application\Admin\Members;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\User;

final class MemberCommandService
{
    public function __construct(
        private readonly EntityStoreInterface $entities
    ) {}

    public function create(array $data): User
    {
        return $this->entities->transactional(function () use ($data): User {
            $user = new User();
            $user->username = (string)($data['username'] ?? '');
            $user->email = (string)($data['email'] ?? '');
            if (!empty($data['password'])) {
                $user->password_hash = password_hash((string)$data['password'], PASSWORD_DEFAULT);
            }
            $user->role_id = isset($data['role_id']) ? (int)$data['role_id'] : (isset($data['role']) ? (int)$data['role'] : 1);
            if (isset($data['status'])) {
                $user->setStatus($data['status']);
            }
            
            $this->entities->persist($user);
            $this->entities->flush();
            return $user;
        });
    }

    public function update(int $id, array $data): ?User
    {
        return $this->entities->transactional(function () use ($id, $data): ?User {
            $user = $this->entities->find(User::class, $id);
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
                $user->password_hash = password_hash((string)$data['password'], PASSWORD_DEFAULT);
            }
            if (isset($data['role_id']) || isset($data['role'])) {
                $user->role_id = (int)($data['role_id'] ?? $data['role']);
            }
            if (isset($data['status'])) {
                $user->setStatus($data['status']);
            }

            $this->entities->persist($user);
            $this->entities->flush();
            return $user;
        });
    }

    public function delete(int $id): bool
    {
        return $this->entities->transactional(function () use ($id): bool {
            $user = $this->entities->find(User::class, $id);
            if (!$user instanceof User) {
                return false;
            }

            $this->entities->remove($user);
            $this->entities->flush();
            return true;
        });
    }

    public function bulkAction(string $action, array $ids, int $bannedRoleId, int $memberRoleId): int
    {
        return $this->entities->transactional(function () use ($action, $ids, $bannedRoleId, $memberRoleId): int {
            $count = 0;
            foreach ($ids as $rawId) {
                $id = (int)$rawId;
                if ($id <= 0) {
                    continue;
                }
                $user = $this->entities->find(User::class, $id);
                if (!$user instanceof User) {
                    continue;
                }

                if ($action === 'ban') {
                    $user->role_id = $bannedRoleId;
                    $this->entities->persist($user);
                    $count++;
                } elseif ($action === 'unban' || $action === 'activate') {
                    $user->role_id = $memberRoleId;
                    $this->entities->persist($user);
                    $count++;
                } elseif ($action === 'delete') {
                    $this->entities->remove($user);
                    $count++;
                }
            }
            $this->entities->flush();
            return $count;
        });
    }
}
