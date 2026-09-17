<?php

declare(strict_types=1);

namespace App\Database\Repositories;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Modules\IdentityAccess\Domain\Repository\RememberLoginTokenRepositoryInterface;
use App\Database\MemoryPdo;
use PDO;

class DatabaseRememberLoginTokenRepository implements RememberLoginTokenRepositoryInterface
{
    private PDO|MemoryPdo $pdo;

    public function __construct(EntityStoreInterface|Connection|PDO|null $source = null)
    {
        if ($source instanceof PDO) {
            $this->pdo = $source;
        } elseif ($source instanceof Connection) {
            $this->pdo = $source->getPdo();
        } elseif ($source instanceof EntityManager) {
            $this->pdo = $source->getConnection()->getPdo();
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->pdo = app(Connection::class)->getPdo();
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $store = app(EntityStoreInterface::class);
            $this->pdo = method_exists($store, 'getConnection') ? $store->getConnection()->getPdo() : Connection::getSharedInstance()->getPdo();
        } elseif (Connection::getSharedInstance() !== null) {
            $this->pdo = Connection::getSharedInstance()->getPdo();
        } else {
            $conn = new Connection();
            $this->pdo = $conn->getPdo();
        }
    }

    public function createToken(int $userId, string $selector, string $secretHash, int $ttlSeconds, ?string $userAgent, ?string $ipAddress): void
    {
        $now = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', time() + $ttlSeconds);

        $stmt = $this->pdo->prepare(
            'INSERT INTO remember_login_tokens (user_id, selector, secret_hash, user_agent, ip_address, expires_at, created_at, updated_at) VALUES (:user_id, :selector, :secret_hash, :user_agent, :ip_address, :expires_at, :created_at, :updated_at)'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':selector' => $selector,
            ':secret_hash' => $secretHash,
            ':user_agent' => $userAgent !== null ? mb_substr($userAgent, 0, 255) : null,
            ':ip_address' => $ipAddress !== null ? mb_substr($ipAddress, 0, 45) : null,
            ':expires_at' => $expiresAt,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);
    }

    public function findBySelector(string $selector): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM remember_login_tokens WHERE selector = :selector LIMIT 1'
        );
        $stmt->execute([':selector' => $selector]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    public function updateToken(int $id, string $newSecretHash, int $ttlSeconds): void
    {
        $now = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', time() + $ttlSeconds);

        $stmt = $this->pdo->prepare(
            'UPDATE remember_login_tokens SET secret_hash = :secret_hash, expires_at = :expires_at, updated_at = :updated_at WHERE id = :id'
        );
        $stmt->execute([
            ':secret_hash' => $newSecretHash,
            ':expires_at' => $expiresAt,
            ':updated_at' => $now,
            ':id' => $id,
        ]);
    }

    public function deleteBySelector(string $selector): void
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM remember_login_tokens WHERE selector = :selector'
        );
        $stmt->execute([':selector' => $selector]);
    }

    public function deleteByUserId(int $userId): void
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM remember_login_tokens WHERE user_id = :user_id'
        );
        $stmt->execute([':user_id' => $userId]);
    }
}
