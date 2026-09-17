<?php

declare(strict_types=1);

namespace App\Database\Repositories;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Modules\IdentityAccess\Domain\Repository\EmailVerificationTokenRepositoryInterface;
use App\Database\MemoryPdo;
use PDO;

class DatabaseEmailVerificationTokenRepository implements EmailVerificationTokenRepositoryInterface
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

    public function createToken(int $userId, string $tokenHash, int $ttlSeconds = 86400): void
    {
        $this->invalidateUnusedForUser($userId);

        $now = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', time() + $ttlSeconds);

        $stmt = $this->pdo->prepare(
            'INSERT INTO email_verification_tokens (user_id, token_hash, expires_at, created_at, used_at) VALUES (:user_id, :token_hash, :expires_at, :created_at, NULL)'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':token_hash' => $tokenHash,
            ':expires_at' => $expiresAt,
            ':created_at' => $now,
        ]);
    }

    public function findByTokenHash(string $tokenHash): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM email_verification_tokens WHERE token_hash = :token_hash LIMIT 1'
        );
        $stmt->execute([':token_hash' => $tokenHash]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    public function markAsUsed(int $id): void
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            'UPDATE email_verification_tokens SET used_at = :used_at WHERE id = :id'
        );
        $stmt->execute([
            ':used_at' => $now,
            ':id' => $id,
        ]);
    }

    public function invalidateUnusedForUser(int $userId): void
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            'UPDATE email_verification_tokens SET used_at = :used_at WHERE user_id = :user_id AND used_at IS NULL'
        );
        $stmt->execute([
            ':used_at' => $now,
            ':user_id' => $userId,
        ]);
    }
}
