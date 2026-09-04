<?php

declare(strict_types=1);

namespace App\Modules\Operations\Domain\Repository;

interface FirewallRepositoryInterface
{
    public function isBanned(string $ip): bool;

    public function banIp(string $ip, string $reason = '', ?string $expiresAt = null): void;

    public function unbanIp(string $ip): bool;

    public function all(): array;
}
