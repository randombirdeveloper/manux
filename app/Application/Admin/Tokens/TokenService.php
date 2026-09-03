<?php

declare(strict_types=1);

namespace App\Application\Admin\Tokens;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\PersonalAccessTokenEntity;
use App\Domain\Entities\User;

final class TokenService
{
    public function __construct(
        private readonly EntityStoreInterface $entities
    ) {}

    public function getTokens(int $limit = 100): array
    {
        return $this->entities->findBy(PersonalAccessTokenEntity::class, [], ['id' => 'DESC'], $limit);
    }

    public function getStats(array $tokens): array
    {
        $total = count($tokens);
        $used = count(array_filter($tokens, fn($t) => $t instanceof PersonalAccessTokenEntity && !empty($t->last_used_at)));
        $active = count(array_filter($tokens, fn($t) => $t instanceof PersonalAccessTokenEntity && (empty($t->expires_at) || strtotime((string)$t->expires_at) > time())));

        return [
            'total' => $total,
            'used' => $used,
            'active' => $active,
        ];
    }

    public function getUserName(int $userId): string
    {
        $user = $this->entities->find(User::class, $userId);
        return $user instanceof User ? $user->username : "User #{$userId}";
    }

    public function revoke(int $id): bool
    {
        return $this->entities->transactional(function () use ($id): bool {
            $token = $this->entities->find(PersonalAccessTokenEntity::class, $id);
            if (!$token instanceof PersonalAccessTokenEntity) {
                return false;
            }

            $this->entities->remove($token);
            $this->entities->flush();
            return true;
        });
    }
}
