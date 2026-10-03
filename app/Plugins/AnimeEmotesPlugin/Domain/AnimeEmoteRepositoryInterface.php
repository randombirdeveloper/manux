<?php

declare(strict_types=1);

namespace App\Plugins\AnimeEmotesPlugin\Domain;

interface AnimeEmoteRepositoryInterface
{
    public function findActiveByTenant(string $tenantId): array;

    public function findById(int $id, string $tenantId = 'default'): ?AnimeEmote;

    public function findByCode(string $tenantId, string $code): ?AnimeEmote;

    public function findByCategory(string $tenantId, int $categoryId): array;

    public function findAll(string $tenantId = 'default', int $limit = 100, int $offset = 0): array;

    public function countAll(string $tenantId = 'default'): int;

    public function save(AnimeEmote $emote): AnimeEmote;

    public function delete(int $id, string $tenantId = 'default'): bool;

    public function findAllCategories(string $tenantId = 'default'): array;

    public function findCategoryById(int $id, string $tenantId = 'default'): ?AnimeEmoteCategory;

    public function saveCategory(AnimeEmoteCategory $category): AnimeEmoteCategory;

    public function deleteCategory(int $id, string $tenantId = 'default'): bool;

    public function updateOrder(int $id, int $orderNum, string $tenantId = 'default'): bool;
}
