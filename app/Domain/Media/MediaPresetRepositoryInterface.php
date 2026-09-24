<?php

declare(strict_types=1);

namespace App\Domain\Media;

use App\Domain\Entities\MediaPreset;

interface MediaPresetRepositoryInterface
{
    public function findById(int $id): ?MediaPreset;

    public function findBySlug(string $slug): ?MediaPreset;

    public function getByType(string $type, bool $activeOnly = true): array;

    public function getAvatars(?string $category = null, bool $activeOnly = true): array;

    public function getBanners(?string $category = null, bool $activeOnly = true): array;

    public function save(MediaPreset $preset): bool;

    public function delete(int $id): bool;

    public function toggle(int $id): bool;

    public function hasSlug(string $slug, ?int $excludeId = null): bool;
}
