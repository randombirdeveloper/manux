<?php

declare(strict_types=1);

namespace App\Plugins\Contracts;

interface ExternalListProviderInterface
{
    public function getProviderKey(): string;

    public function getProviderName(): string;

    public function search(string $query, string $type = 'anime', int $limit = 10): array;

    public function importUserList(string $remoteUsernameOrToken, array $options = []): array;

    public function getRateLimitStatus(): array;
}
