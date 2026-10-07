<?php

declare(strict_types=1);

namespace App\Auth;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\PersonalAccessTokenEntity;
use App\Domain\Repositories\TokenRepositoryInterface;

class PersonalAccessToken
{
    private readonly TokenRepositoryInterface $tokens;

    public function __construct(TokenRepositoryInterface|EntityStoreInterface|null $tokens = null)
    {
        if ($tokens instanceof TokenRepositoryInterface) {
            $this->tokens = $tokens;
        } elseif ($tokens instanceof EntityStoreInterface) {
            $repoClass = 'App\Infrastructure\Persistence\EntityManagerTokenRepository';
            $this->tokens = class_exists($repoClass) ? new $repoClass($tokens) : new class () implements TokenRepositoryInterface {
                public function find(int $id): ?object
                {
                    return null;
                }
                public function findAll(): array
                {
                    return [];
                }
                public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
                {
                    return [];
                }
                public function findOneBy(array $criteria): ?object
                {
                    return null;
                }
                public function save(object $entity): void
                {
                }
                public function delete(object $entity): void
                {
                }
                public function findByTokenHash(string $tokenHash): ?PersonalAccessTokenEntity
                {
                    return null;
                }
                public function findActiveByUser(int $userId): array
                {
                    return [];
                }
                public function revokeAllForUser(int $userId): int
                {
                    return 0;
                }
            };
        } elseif (\App\Core\Container::getInstance()->has(TokenRepositoryInterface::class)) {
            $this->tokens = \App\Core\Container::getInstance()->get(TokenRepositoryInterface::class);
        } else {
            $repoClass = 'App\Infrastructure\Persistence\EntityManagerTokenRepository';
            $emClass = 'App\Database\EntityManager';
            if (class_exists($repoClass) && class_exists($emClass)) {
                $em = \App\Core\Container::getInstance()->has($emClass) ? \App\Core\Container::getInstance()->get($emClass) : new $emClass();
                $this->tokens = new $repoClass($em);
            } else {
                $this->tokens = new class () implements TokenRepositoryInterface {
                    public function find(int $id): ?object
                    {
                        return null;
                    }
                    public function findAll(): array
                    {
                        return [];
                    }
                    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
                    {
                        return [];
                    }
                    public function findOneBy(array $criteria): ?object
                    {
                        return null;
                    }
                    public function save(object $entity): void
                    {
                    }
                    public function delete(object $entity): void
                    {
                    }
                    public function findByTokenHash(string $tokenHash): ?PersonalAccessTokenEntity
                    {
                        return null;
                    }
                    public function findActiveByUser(int $userId): array
                    {
                        return [];
                    }
                    public function revokeAllForUser(int $userId): int
                    {
                        return 0;
                    }
                };
            }
        }
    }

    public static function createToken(int $userId, string $name = 'default', array $scopes = ['*']): array
    {
        $plainText = bin2hex(random_bytes(32));

        return [
            'user_id' => $userId,
            'name' => $name,
            'token_hash' => hash('sha256', $plainText),
            'plain_text_token' => $plainText,
            'scopes' => $scopes,
            'created_at' => date('Y-m-d H:i:s'),
        ];
    }

    public static function generate(int $userId, array $scopes = ['*']): string
    {
        return self::createToken($userId, 'default', $scopes)['plain_text_token'];
    }

    public function issueToken(int $userId, string $name, array $scopes = ['*'], ?int $ttlSeconds = 2592000, ?int $tenantId = null): string
    {
        $tokenData = self::createToken($userId, $name, $scopes);
        $token = new PersonalAccessTokenEntity();
        $token->tenant_id = $tenantId;
        $token->user_id = $userId;
        $token->name = $name;
        $token->token_hash = $tokenData['token_hash'];
        $token->abilities_json = json_encode(array_values($scopes), JSON_THROW_ON_ERROR);
        $token->expires_at = $ttlSeconds === null ? null : date('Y-m-d H:i:s', time() + max(1, $ttlSeconds));
        $this->tokens->save($token);

        return $tokenData['plain_text_token'];
    }

    public function revokeToken(string $plainTextToken, int $userId): bool
    {
        $token = $this->findByPlainTextToken($plainTextToken);
        if (!$token instanceof PersonalAccessTokenEntity || $token->user_id !== $userId || $token->revoked_at !== null) {
            return false;
        }

        $token->revoked_at = date('Y-m-d H:i:s');
        $this->tokens->save($token);
        return true;
    }

    public static function verify(string $plainTextToken, string $hash): bool
    {
        return hash_equals(hash('sha256', $plainTextToken), $hash);
    }

    public function verifyToken(string $token): ?array
    {
        if (trim($token) === '') {
            return null;
        }

        $pat = $this->findByPlainTextToken($token);
        if (!$pat instanceof PersonalAccessTokenEntity || $pat->revoked_at !== null) {
            return null;
        }

        if ($pat->expires_at !== null && strtotime($pat->expires_at) <= time()) {
            return null;
        }

        $decoded = json_decode($pat->abilities_json, true, 32, JSON_THROW_ON_ERROR);
        $abilities = is_array($decoded) ? array_values($decoded) : [];
        $pat->last_used_at = date('Y-m-d H:i:s');
        $this->tokens->save($pat);

        return [
            'token_id' => $pat->id,
            'user_id' => $pat->user_id,
            'scopes' => $abilities,
            'tenant_id' => $pat->tenant_id,
        ];
    }

    private function findByPlainTextToken(string $plainTextToken): ?PersonalAccessTokenEntity
    {
        return $this->tokens->findByTokenHash(hash('sha256', $plainTextToken));
    }
}
