<?php

declare(strict_types=1);

namespace App\Core\I18n;

interface UniversalCatalogInterface
{
    public function has(string $key): bool;

    public function get(string $key, array $replace = []): mixed;

    public function all(): array;

    public function registerSource(UniversalSource $source): void;

    public function getGroup(string $group): array;

    public function hasGroup(string $group): bool;

    public function unregisterFeature(string $featureId): void;

    public function reset(): void;
}
