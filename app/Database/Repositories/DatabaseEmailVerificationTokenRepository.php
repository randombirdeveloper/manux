<?php

declare(strict_types=1);

namespace App\Database\Repositories;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Modules\IdentityAccess\Domain\Repository\EmailVerificationTokenRepositoryInterface;
use PDO;

class DatabaseEmailVerificationTokenRepository implements EmailVerificationTokenRepositoryInterface
{
    private Connection|PDO|MemoryPdo $connection;

    public function __construct(EntityStoreInterface|Connection|PDO|MemoryPdo|null $source = null)
    {
        if ($source instanceof PDO || $source instanceof MemoryPdo || $source instanceof Connection) {
            $this->connection = $source;
        } elseif ($source instanceof EntityManager) {
            $this->connection = $source->getConnection();
        } elseif (function_exists('app') && app()->has(EntityManager::class)) {
            $this->connection = app(EntityManager::class)->getConnection();
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->connection = app(Connection::class);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $store = app(EntityStoreInterface::class);
            $this->connection = method_exists($store, 'getConnection') ? $store->getConnection() : (Connection::getSharedInstance() ?? new Connection());
        } elseif (Connection::getSharedInstance() !== null) {
            $this->connection = Connection::getSharedInstance();
        } else {
            $this->connection = new Connection();
        }
    }

    private function tokenQuery(): QueryBuilder
    {
        return (new QueryBuilder($this->connection))->table('email_verification_tokens');
    }

    public function createToken(int $userId, string $tokenHash, int $ttlSeconds = 86400): void
    {
        $this->invalidateUnusedForUser($userId);

        $now = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', time() + $ttlSeconds);

        $this->tokenQuery()->insert([
            'user_id' => $userId,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
            'created_at' => $now,
            'used_at' => null,
        ]);
    }

    public function findByTokenHash(string $tokenHash): ?array
    {
        $row = $this->tokenQuery()->where('token_hash', $tokenHash)->first();

        return is_array($row) ? $row : null;
    }

    public function markAsUsed(int $id): void
    {
        $now = date('Y-m-d H:i:s');
        $this->tokenQuery()->where('id', $id)->update([
            'used_at' => $now,
        ]);
    }

    public function invalidateUnusedForUser(int $userId): void
    {
        $now = date('Y-m-d H:i:s');
        $this->tokenQuery()->where('user_id', $userId)->whereNull('used_at')->update([
            'used_at' => $now,
        ]);
    }
}
