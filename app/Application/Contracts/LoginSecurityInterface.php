<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface LoginSecurityInterface
{
    public function inspect(string $email, string $ipAddress): array;

    public function recordAttempt(string $email, string $ipAddress, string $userAgent, bool $successful, ?int $userId = null, string $country = '', string $city = ''): void;

    public function sessions(int $userId): array;

    public function revokeSession(int $userId, string $sessionHash): bool;

    public function currentSessionRevoked(int $userId): bool;
}
