<?php

declare(strict_types=1);

namespace Marketplace\Application;

use PDO;
use InvalidArgumentException;

final class MarketplaceAuthService
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function register(string $email, string $username, string $password): array
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid email format');
        }

        if (strlen($username) < 3 || strlen($username) > 32 || preg_match('/^[a-zA-Z0-9_-]+$/', $username) !== 1) {
            throw new InvalidArgumentException('Invalid username format');
        }

        if (strlen($password) < 8) {
            throw new InvalidArgumentException('Password must be at least 8 characters');
        }

        $now = gmdate('Y-m-d H:i:s');
        $hashAlgo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
        $hash = password_hash($password, $hashAlgo);

        $stmt = $this->pdo->prepare('
            INSERT INTO marketplace_users (email, username, password_hash, created_at, updated_at)
            VALUES (:email, :username, :hash, :created_at, :updated_at)
        ');
        $stmt->execute([
            'email' => $email,
            'username' => $username,
            'hash' => $hash,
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
            'id' => $userId,
            'email' => $email,
            'username' => $username,
            'publisher_id' => $pubId,
        ];
    }

    public function login(string $identifier, string $password): ?array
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

        if (!is_array($user) || !password_verify($password, (string)$user['password_hash'])) {
            return null;
        }

        return [
            'id' => (int)$user['id'],
            'email' => (string)$user['email'],
            'username' => (string)$user['username'],
            'publisher_id' => $user['publisher_id'] !== null ? (int)$user['publisher_id'] : null,
            'role' => (string)($user['publisher_role'] ?? 'developer'),
        ];
    }

    public function createToken(int $userId, ?int $publisherId, string $name, array $scopes, ?int $ttlSeconds = null): array
    {
        $plainToken = 'mkt_' . bin2hex(random_bytes(24));
        $hash = hash('sha256', $plainToken);
        $now = gmdate('Y-m-d H:i:s');
        $expiresAt = $ttlSeconds !== null ? gmdate('Y-m-d H:i:s', time() + $ttlSeconds) : null;

        $stmt = $this->pdo->prepare('
            INSERT INTO api_tokens (user_id, publisher_id, token_hash, name, scopes, expires_at, created_at)
            VALUES (:user_id, :pub_id, :hash, :name, :scopes, :expires_at, :created_at)
        ');
        $stmt->execute([
            'user_id' => $userId,
            'pub_id' => $publisherId,
            'hash' => $hash,
            'name' => $name,
            'scopes' => json_encode($scopes),
            'expires_at' => $expiresAt,
            'created_at' => $now,
        ]);

        $tokenId = (int)$this->pdo->lastInsertId();

        return [
            'id' => $tokenId,
            'token' => $plainToken,
            'name' => $name,
            'scopes' => $scopes,
            'expires_at' => $expiresAt,
        ];
    }

    public function verifyToken(string $plainToken): ?array
    {
        $hash = hash('sha256', $plainToken);
        $stmt = $this->pdo->prepare('
            SELECT t.*, u.username, u.email, u.status as user_status, p.slug as publisher_slug, p.is_suspended as publisher_suspended
            FROM api_tokens t
            JOIN marketplace_users u ON u.id = t.user_id
            LEFT JOIN publisher_organizations p ON p.id = t.publisher_id
            WHERE t.token_hash = :hash AND t.revoked_at IS NULL
            LIMIT 1
        ');
        $stmt->execute(['hash' => $hash]);
        $row = $stmt->fetch();

        if (!is_array($row)) {
            return null;
        }

        if ((string)$row['user_status'] !== 'active' || (int)($row['publisher_suspended'] ?? 0) === 1) {
            return null;
        }

        if ($row['expires_at'] !== null && strtotime((string)$row['expires_at']) < time()) {
            return null;
        }

        $now = gmdate('Y-m-d H:i:s');
        $upStmt = $this->pdo->prepare('UPDATE api_tokens SET last_used_at = :now WHERE id = :id');
        $upStmt->execute(['now' => $now, 'id' => $row['id']]);

        return [
            'token_id' => (int)$row['id'],
            'user_id' => (int)$row['user_id'],
            'username' => (string)$row['username'],
            'email' => (string)$row['email'],
            'publisher_id' => $row['publisher_id'] !== null ? (int)$row['publisher_id'] : null,
            'publisher_slug' => (string)($row['publisher_slug'] ?? ''),
            'scopes' => (array)json_decode((string)$row['scopes'], true),
        ];
    }

    public function revokeToken(int $tokenId, int $userId): bool
    {
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('
            UPDATE api_tokens SET revoked_at = :now WHERE id = :id AND user_id = :user_id
        ');
        $stmt->execute(['now' => $now, 'id' => $tokenId, 'user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }
}
