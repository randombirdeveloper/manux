<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Repositories;

interface BlogSettingsRepositoryInterface
{
    public function get(string $tenantId, string $key, mixed $default = null): mixed;
    public function all(string $tenantId = 'default'): array;
    public function set(string $tenantId, string $key, mixed $value): void;
    public function setMultiple(string $tenantId, array $settings): void;
}
