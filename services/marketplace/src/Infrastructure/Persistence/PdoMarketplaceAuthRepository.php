<?php

declare(strict_types=1);

namespace Marketplace\Infrastructure\Persistence;

use Marketplace\Domain\Repository\MarketplaceAuthRepositoryInterface;
use PDO;

final class PdoMarketplaceAuthRepository implements MarketplaceAuthRepositoryInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function createUserWithPublisher(string $email, string $username, string $passwordHash, string $now): array
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO marketplace_users (email, username, password_hash, created_at, updated_at)
            VALUES (:email, :username, :hash, :created_at, :updated_at)
        ');
        $stmt->execute([
            'email' => $email,
            'username' => $username,
            'hash' => $passwordHash,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $userId = (int)$this->pdo->lastInsertId();

        $pubStmt = $this->pdo->prepare('
            INSERT INTO publisher_organizations (slug, name, is_verified, created_at, updated_at)
            VALUES (:slug, :name, 0, :created_at, :updated_at)
        ');
        $pubStmt->execute([
            'slug' => $username,
            'name' => $username,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $pubId = (int)$this->pdo->lastInsertId();

        $memberStmt = $this->pdo->prepare('
            INSERT INTO publisher_members (publisher_id, user_id, role, created_at)
            VALUES (:pub_id, :user_id, :role, :created_at)
        ');
        $memberStmt->execute([
            'pub_id' => $pubId,
            'user_id' => $userId,
            'role' => 'owner',
            'created_at' => $now,
        ]);

        return [
            'user_id' => $userId,
            'publisher_id' => $pubId,
        ];
    }

    public function findActiveUserByIdentifier(string $identifier): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT u.*, pm.publisher_id, pm.role as publisher_role
            FROM marketplace_users u
            LEFT JOIN publisher_members pm ON pm.user_id = u.id
            WHERE (u.email = :id_email OR u.username = :id_user) AND u.status = "active"
            LIMIT 1
        ');
        $stmt->execute([
            'id_email' => $identifier,
            'id_user' => $identifier,
        ]);
        $user = $stmt->fetch();
        return is_array($user) ? $user : null;
    }

    public function insertApiToken(int $userId, ?int $publisherId, string $tokenHash, string $name, array $scopes, ?string $expiresAt, string $now): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO api_tokens (user_id, publisher_id, token_hash, name, scopes, expires_at, created_at)
            VALUES (:user_id, :pub_id, :hash, :name, :scopes, :expires_at, :created_at)
        ');
        $stmt->execute([
            'user_id' => $userId,
            'pub_id' => $publisherId,
            'hash' => $tokenHash,
            'name' => $name,
            'scopes' => json_encode($scopes),
            'expires_at' => $expiresAt,
            'created_at' => $now,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function findActiveTokenByHash(string $tokenHash): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT t.*, u.username, u.email, u.status as user_status, p.slug as publisher_slug, p.is_suspended as publisher_suspended
            FROM api_tokens t
            JOIN marketplace_users u ON u.id = t.user_id
            LEFT JOIN publisher_organizations p ON p.id = t.publisher_id
            WHERE t.token_hash = :hash AND t.revoked_at IS NULL
            LIMIT 1
        ');
        $stmt->execute(['hash' => $tokenHash]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function touchTokenLastUsed(int $tokenId, string $now): void
    {
        $upStmt = $this->pdo->prepare('UPDATE api_tokens SET last_used_at = :now WHERE id = :id');
        $upStmt->execute(['now' => $now, 'id' => $tokenId]);
    }

    public function revokeUserToken(int $tokenId, int $userId, string $now): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE api_tokens SET revoked_at = :now WHERE id = :id AND user_id = :user_id
        ');
        $stmt->execute(['now' => $now, 'id' => $tokenId, 'user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }
}
