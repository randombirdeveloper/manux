<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\LayoutRevision;
use App\Domain\Entities\PageLayout;
use App\Application\Contracts\PageLayoutRepositoryInterface as ApplicationPageLayoutRepositoryInterface;
use App\Modules\Experience\Domain\Repository\LayoutRevisionRepositoryInterface;
use App\Modules\Experience\Domain\Repository\PageLayoutRepositoryInterface;

class DatabasePageLayoutRepository implements PageLayoutRepositoryInterface, LayoutRevisionRepositoryInterface, ApplicationPageLayoutRepositoryInterface
{
    private EntityStoreInterface $entityStore;
    private array $slugCache = [];
    private array $resolvedCache = [];

    public function __construct(EntityStoreInterface|Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new EntityManager();
        }
    }

    private function l2Cache(bool $onlyProd = false): ?\App\Cache\HybridCacheManager
    {
        if ($onlyProd && (string)($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production') === 'testing') {
            return null;
        }
        return (function_exists('app') && app()->has(\App\Cache\HybridCacheManager::class))
            ? app(\App\Cache\HybridCacheManager::class)
            : null;
    }

    private function readL2(string $key, bool &$hit): ?array
    {
        $hit = false;
        $l2 = $this->l2Cache(true);
        if ($l2 === null) {
            return null;
        }
        try {
            $cached = $l2->get($key);
            if (is_array($cached) && array_key_exists('__hit', $cached)) {
                $hit = true;
                return is_array($cached['data'] ?? null) ? $cached['data'] : null;
            }
        } catch (\Throwable) {
            $hit = false;
        }
        return null;
    }

    private function writeL2(string $key, ?array $data): ?array
    {
        $l2 = $this->l2Cache(true);
        if ($l2 !== null) {
            try {
                $l2->tags(['page_layouts'])->set($key, ['__hit' => true, 'data' => $data], 3600);
            } catch (\Throwable) {
                $l2 = null;
            }
        }
        return $data;
    }

    private function flushLayoutCache(): void
    {
        $this->slugCache = [];
        $this->resolvedCache = [];
        $l2 = $this->l2Cache();
        if ($l2 !== null) {
            try {
                $l2->flushTags(['page_layouts']);
            } catch (\Throwable) {
                $l2 = null;
            }
        }
    }

    public function saveLayout(string $name, string $slug, array $layoutData, string $routePattern = '', string $tenantId = 'default', int $authorId = 0): int
    {
        $json = json_encode($layoutData, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $layout = $this->entityStore->findOneBy(PageLayout::class, ['slug' => $slug, 'tenant_id' => $tenantId]);
        if (!($layout instanceof PageLayout)) {
            $layout = new PageLayout();
            $layout->slug = $slug;
            $layout->tenant_id = $tenantId;
        }

        $layout->name = $name;
        $layout->route_pattern = $routePattern;
        $layout->layout_data = $json;
        $layout->updated_at = date('Y-m-d H:i:s');
        $this->entityStore->save($layout);
        $this->flushLayoutCache();

        $layoutId = (int)$layout->id;
        if ($layoutId > 0) {
            $this->createRevision($layoutId, $layoutData, $authorId);
        }

        return $layoutId;
    }

    private function formatLayoutRow(PageLayout $layout): array
    {
        return [
            'id' => $layout->id,
            'name' => $layout->name,
            'slug' => $layout->slug,
            'route_pattern' => $layout->route_pattern,
            'layout_data' => json_decode((string)$layout->layout_data, true),
            'updated_at' => $layout->updated_at,
        ];
    }

    public function getLayoutBySlug(string $slug, string $tenantId = 'default'): ?array
    {
        $cacheKey = $tenantId . ':' . $slug;
        if (array_key_exists($cacheKey, $this->slugCache)) {
            return $this->slugCache[$cacheKey];
        }

        $l2Key = 'page_layout_slug_' . md5($cacheKey);
        $hit = false;
        $cached = $this->readL2($l2Key, $hit);
        if ($hit) {
            return $this->slugCache[$cacheKey] = $cached;
        }

        $layout = $this->entityStore->findOneBy(PageLayout::class, ['slug' => $slug, 'tenant_id' => $tenantId]);
        $result = $layout instanceof PageLayout ? $this->formatLayoutRow($layout) : null;
        return $this->slugCache[$cacheKey] = $this->writeL2($l2Key, $result);
    }

    public function getLayoutById(int $id): ?array
    {
        $layout = $this->entityStore->find(PageLayout::class, $id);
        return $layout instanceof PageLayout ? $this->formatLayoutRow($layout) : null;
    }

    public function getAllLayouts(string $tenantId = 'default'): array
    {
        $records = $this->entityStore->findBy(PageLayout::class, ['tenant_id' => $tenantId], ['name' => 'ASC']);
        return array_map(fn ($row) => [
            'id' => $row->id, 'name' => $row->name, 'slug' => $row->slug,
            'route_pattern' => $row->route_pattern, 'updated_at' => $row->updated_at,
        ], $records);
    }

    public function deleteLayout(string $slug, string $tenantId = 'default'): bool
    {
        $layout = $this->entityStore->findOneBy(PageLayout::class, ['slug' => $slug, 'tenant_id' => $tenantId]);
        if ($layout instanceof PageLayout) {
            return $this->deleteLayoutById((int)$layout->id);
        }
        $affected = $this->entityStore->deleteWhere(PageLayout::class, ['slug' => $slug, 'tenant_id' => $tenantId]);
        $this->flushLayoutCache();
        return $affected > 0;
    }

    public function deleteLayoutById(int $id): bool
    {
        $this->entityStore->deleteWhere(LayoutRevision::class, ['layout_id' => $id]);
        $affected = $this->entityStore->deleteWhere(PageLayout::class, ['id' => $id]);
        $this->flushLayoutCache();
        return $affected > 0;
    }

    public function createRevision(int $layoutId, array $layoutData, int $authorId = 0): int
    {
        $revision = new LayoutRevision();
        $revision->layout_id = $layoutId;
        $revision->version = $this->entityStore->count(LayoutRevision::class, ['layout_id' => $layoutId]) + 1;
        $revision->author_id = $authorId;
        $revision->data_json = json_encode($layoutData, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $revision->created_at = date('Y-m-d H:i:s');

        $this->entityStore->save($revision);
        return (int)$revision->id;
    }

    public function getRevisions(int $layoutId): array
    {
        $records = $this->entityStore->findBy(LayoutRevision::class, ['layout_id' => $layoutId], ['version' => 'DESC']);
        return array_map(fn ($row) => ['id' => $row->id, 'version' => $row->version, 'author_id' => $row->author_id, 'created_at' => $row->created_at], $records);
    }

    public function rollbackToRevision(int $layoutId, int $revisionId): bool
    {
        $revision = $this->entityStore->findOneBy(LayoutRevision::class, ['id' => $revisionId, 'layout_id' => $layoutId]);
        $layout = $this->entityStore->find(PageLayout::class, $layoutId);
        if (!($revision instanceof LayoutRevision) || !($layout instanceof PageLayout)) {
            return false;
        }

        $layout->layout_data = $revision->data_json;
        $layout->updated_at = date('Y-m-d H:i:s');
        $this->entityStore->save($layout);
        $this->flushLayoutCache();

        $data = json_decode((string)$layout->layout_data, true);
        if (is_array($data)) {
            $this->createRevision($layoutId, $data, (int)$revision->author_id);
        }

        return true;
    }

    public function findByLayout(int $layoutId, int $limit = 20): array
    {
        return $this->entityStore->findBy(LayoutRevision::class, ['layout_id' => $layoutId], ['version' => 'DESC'], $limit);
    }
    public function findById(int $id): ?object
    {
        return $this->entityStore->find(LayoutRevision::class, $id);
    }
    public function save(object $revision): void
    {
        $this->entityStore->save($revision);
    }
    public function delete(object $revision): void
    {
        $this->entityStore->delete($revision);
    }
    public function getDefaultHomeLayout(): array
    {
        return $this->getDefaultLayoutForPageType('home');
    }
    public function getDefaultLayoutForPageType(string $pageType): array
    {
        return DefaultPageLayoutProvider::get($pageType);
    }

    public function resolveLayout(string $pageType, ?string $specificKey = null, string $tenantId = 'default', string $theme = 'default'): ?array
    {
        $cacheKey = "{$tenantId}:{$theme}:{$pageType}:" . ($specificKey ?? '');
        if (array_key_exists($cacheKey, $this->resolvedCache)) {
            return $this->resolvedCache[$cacheKey];
        }

        $l2Key = 'page_layout_resolved_' . md5($cacheKey);
        $hit = false;
        $cached = $this->readL2($l2Key, $hit);
        if ($hit) {
            return $this->resolvedCache[$cacheKey] = $cached;
        }

        if ($specificKey !== null && $specificKey !== '') {
            $specificLayout = $this->entityStore->findOneBy(PageLayout::class, ['slug' => $specificKey, 'tenant_id' => $tenantId, 'is_active' => 1]);
            if ($specificLayout instanceof PageLayout) {
                $decoded = json_decode((string)$specificLayout->layout_data, true);
                return $this->resolvedCache[$cacheKey] = $this->writeL2($l2Key, [
                    'id' => (int)$specificLayout->id, 'name' => (string)$specificLayout->name, 'slug' => (string)$specificLayout->slug,
                    'page_type' => (string)($decoded['page_type'] ?? 'category_specific'), 'route_pattern' => (string)$specificLayout->route_pattern,
                    'layout_data' => $decoded, 'updated_at' => (string)$specificLayout->updated_at,
                ]);
            }
        }

        $candidateSlugs = $pageType === 'home' ? [$pageType, 'page_' . $pageType, 'shell_global'] : [$pageType, 'page_' . $pageType];
        $bestLayout = null;
        foreach ($candidateSlugs as $candidateSlug) {
            $found = $this->entityStore->findOneBy(PageLayout::class, ['slug' => $candidateSlug, 'tenant_id' => $tenantId, 'theme' => $theme, 'is_active' => 1])
                ?? $this->entityStore->findOneBy(PageLayout::class, ['slug' => $candidateSlug, 'tenant_id' => $tenantId, 'is_active' => 1]);

            if ($found instanceof PageLayout && ($bestLayout === null || (string)$found->updated_at > (string)$bestLayout->updated_at || ((string)$found->updated_at === (string)$bestLayout->updated_at && (int)$found->id > (int)$bestLayout->id))) {
                $bestLayout = $found;
            }
        }

        if ($bestLayout instanceof PageLayout) {
            $decoded = json_decode((string)$bestLayout->layout_data, true);
            return $this->resolvedCache[$cacheKey] = $this->writeL2($l2Key, [
                'id' => (int)$bestLayout->id, 'name' => (string)$bestLayout->name, 'slug' => (string)$bestLayout->slug,
                'page_type' => (string)($decoded['page_type'] ?? $pageType), 'route_pattern' => (string)$bestLayout->route_pattern,
                'layout_data' => is_array($decoded) ? $decoded : [], 'updated_at' => (string)$bestLayout->updated_at,
            ]);
        }

        return $this->resolvedCache[$cacheKey] = $this->writeL2($l2Key, [
            'id' => 0, 'name' => $pageType, 'slug' => $pageType, 'page_type' => $pageType,
            'route_pattern' => '', 'layout_data' => $this->getDefaultLayoutForPageType($pageType), 'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
