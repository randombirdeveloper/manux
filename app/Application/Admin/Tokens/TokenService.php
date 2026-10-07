<?php

declare(strict_types=1);

namespace App\Application\Admin\Tokens;

use App\Domain\Entities\PersonalAccessTokenEntity;
use App\Domain\Entities\User;
use App\Domain\Repositories\TokenRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;

final class TokenService
{
    public function __construct(
        private readonly TokenRepositoryInterface $tokens,
        private readonly UserRepositoryInterface $users,
        private readonly ?TransactionManagerInterface $transactionManager = null
    ) {
    }

    public function getTokens(int $limit = 100): array
    {
        return $this->tokens->findBy([], ['id' => 'DESC'], $limit);
    }

    public function getStats(array $tokens): array
    {
        $total = count($tokens);
        $used = count(array_filter($tokens, fn ($t) => $t instanceof PersonalAccessTokenEntity && !empty($t->last_used_at)));
        $active = count(array_filter($tokens, fn ($t) => $t instanceof PersonalAccessTokenEntity && (empty($t->expires_at) || strtotime((string)$t->expires_at) > time())));

        return [
            'total' => $total,
            'used' => $used,
            'active' => $active,
        ];
    }

    public function getUserName(int $userId): string
    {
        $user = $this->users->find($userId);
        return $user instanceof User ? $user->username : "User #{$userId}";
    }

    public function revoke(int $id): bool
    {
        return $this->transactional(function () use ($id): bool {
            $token = $this->tokens->find($id);
            if (!$token instanceof PersonalAccessTokenEntity) {
                return false;
            }

            $this->tokens->delete($token);
            return true;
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
