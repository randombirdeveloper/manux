<?php

declare(strict_types=1);

namespace App\Database\Repositories;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Modules\IdentityAccess\Domain\Repository\RememberLoginTokenRepositoryInterface;
use PDO;

class DatabaseRememberLoginTokenRepository implements RememberLoginTokenRepositoryInterface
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
        return (new QueryBuilder($this->connection))->table('remember_login_tokens');
    }

    public function createToken(int $userId, string $selector, string $secretHash, int $ttlSeconds, ?string $userAgent, ?string $ipAddress): void
    {
        $now = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', time() + $ttlSeconds);

        $this->tokenQuery()->insert([
            'user_id' => $userId,
            'selector' => $selector,
            'secret_hash' => $secretHash,
            'user_agent' => $userAgent !== null ? mb_substr($userAgent, 0, 255) : null,
            'ip_address' => $ipAddress !== null ? mb_substr($ipAddress, 0, 45) : null,
            'expires_at' => $expiresAt,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function findBySelector(string $selector): ?array
    {
        $row = $this->tokenQuery()->where('selector', $selector)->first();

        return is_array($row) ? $row : null;
    }

    public function updateToken(int $id, string $newSecretHash, int $ttlSeconds): void
    {
        $now = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', time() + $ttlSeconds);

        $this->tokenQuery()->where('id', $id)->update([
            'secret_hash' => $newSecretHash,
            'expires_at' => $expiresAt,
            'updated_at' => $now,
        ]);
    }

    public function deleteBySelector(string $selector): void
    {
        $this->tokenQuery()->where('selector', $selector)->delete();
    }

    public function deleteByUserId(int $userId): void
    {
        $this->tokenQuery()->where('user_id', $userId)->delete();
    }
}
