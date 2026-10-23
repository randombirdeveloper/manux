<?php

declare(strict_types=1);

namespace Marketplace\Application;

use InvalidArgumentException;
use Marketplace\Domain\Repository\MarketplaceAuthRepositoryInterface;
use Marketplace\Infrastructure\Persistence\PdoMarketplaceAuthRepository;
use PDO;

final class MarketplaceAuthService
{
    private readonly MarketplaceAuthRepositoryInterface $repository;

    public function __construct(PDO|MarketplaceAuthRepositoryInterface $pdoOrRepository)
    {
        $this->repository = $pdoOrRepository instanceof PDO
            ? new PdoMarketplaceAuthRepository($pdoOrRepository)
            : $pdoOrRepository;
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

        $created = $this->repository->createUserWithPublisher($email, $username, $hash, $now);

        return [
            'id' => $created['user_id'],
            'email' => $email,
            'username' => $username,
            'publisher_id' => $created['publisher_id'],
        ];
    }

    public function login(string $identifier, string $password): ?array
    {
        $user = $this->repository->findActiveUserByIdentifier($identifier);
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

        $tokenId = $this->repository->insertApiToken($userId, $publisherId, $hash, $name, $scopes, $expiresAt, $now);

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
        $row = $this->repository->findActiveTokenByHash($hash);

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
        $this->repository->touchTokenLastUsed((int)$row['id'], $now);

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
        return $this->repository->revokeUserToken($tokenId, $userId, $now);
    }
}
