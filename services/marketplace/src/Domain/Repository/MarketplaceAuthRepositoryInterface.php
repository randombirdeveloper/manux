<?php

declare(strict_types=1);

namespace Marketplace\Domain\Repository;

interface MarketplaceAuthRepositoryInterface
{
    public function createUserWithPublisher(string $email, string $username, string $passwordHash, string $now): array;

    public function findActiveUserByIdentifier(string $identifier): ?array;

    public function insertApiToken(int $userId, ?int $publisherId, string $tokenHash, string $name, array $scopes, ?string $expiresAt, string $now): int;

    public function findActiveTokenByHash(string $tokenHash): ?array;

    public function touchTokenLastUsed(int $tokenId, string $now): void;

    public function revokeUserToken(int $tokenId, int $userId, string $now): bool;
}
