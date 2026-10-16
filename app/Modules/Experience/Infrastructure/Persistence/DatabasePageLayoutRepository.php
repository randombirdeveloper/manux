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

        $layoutId = (int)$layout->id;
        if ($layoutId > 0) {
            $this->createRevision($layoutId, $layoutData, $authorId);
        }

        return $layoutId;
    }

    public function getLayoutBySlug(string $slug, string $tenantId = 'default'): ?array
    {
        $layout = $this->entityStore->findOneBy(PageLayout::class, ['slug' => $slug, 'tenant_id' => $tenantId]);
        if (!($layout instanceof PageLayout)) {
            return null;
        }

        return [
            'id' => $layout->id,
            'name' => $layout->name,
            'slug' => $layout->slug,
            'route_pattern' => $layout->route_pattern,
            'layout_data' => json_decode((string)$layout->layout_data, true),
            'updated_at' => $layout->updated_at,
        ];
    }

    public function getLayoutById(int $id): ?array
    {
        $layout = $this->entityStore->find(PageLayout::class, $id);
        if (!($layout instanceof PageLayout)) {
            return null;
        }

        return [
            'id' => $layout->id,
            'name' => $layout->name,
            'slug' => $layout->slug,
            'route_pattern' => $layout->route_pattern,
            'layout_data' => json_decode((string)$layout->layout_data, true),
            'updated_at' => $layout->updated_at,
        ];
    }

    public function getAllLayouts(string $tenantId = 'default'): array
    {
        $records = $this->entityStore->findBy(PageLayout::class, ['tenant_id' => $tenantId], ['name' => 'ASC']);
        $layouts = [];
        foreach ($records as $row) {
            $layouts[] = [
                'id' => $row->id,
                'name' => $row->name,
                'slug' => $row->slug,
                'route_pattern' => $row->route_pattern,
                'updated_at' => $row->updated_at,
            ];
        }

        return $layouts;
    }

    public function deleteLayout(string $slug, string $tenantId = 'default'): bool
    {
        $layout = $this->entityStore->findOneBy(PageLayout::class, ['slug' => $slug, 'tenant_id' => $tenantId]);
        if ($layout instanceof PageLayout) {
            $this->entityStore->deleteWhere(LayoutRevision::class, ['layout_id' => (int)$layout->id]);
            $affected = $this->entityStore->deleteWhere(PageLayout::class, ['id' => (int)$layout->id]);
            return $affected > 0;
        }
        $affected = $this->entityStore->deleteWhere(PageLayout::class, ['slug' => $slug, 'tenant_id' => $tenantId]);
        return $affected > 0;
    }

    public function deleteLayoutById(int $id): bool
    {
        $this->entityStore->deleteWhere(LayoutRevision::class, ['layout_id' => $id]);
        $affected = $this->entityStore->deleteWhere(PageLayout::class, ['id' => $id]);
        return $affected > 0;
    }

    public function createRevision(int $layoutId, array $layoutData, int $authorId = 0): int
    {
        $count = $this->entityStore->count(LayoutRevision::class, ['layout_id' => $layoutId]);
        $version = $count + 1;

        $revision = new LayoutRevision();
        $revision->layout_id = $layoutId;
        $revision->version = $version;
        $revision->author_id = $authorId;
        $revision->data_json = json_encode($layoutData, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $revision->created_at = date('Y-m-d H:i:s');

        $this->entityStore->save($revision);
        return (int)$revision->id;
    }

    public function getRevisions(int $layoutId): array
    {
        $records = $this->entityStore->findBy(LayoutRevision::class, ['layout_id' => $layoutId], ['version' => 'DESC']);
        $revisions = [];
        foreach ($records as $row) {
            $revisions[] = [
                'id' => $row->id,
                'version' => $row->version,
                'author_id' => $row->author_id,
                'created_at' => $row->created_at,
            ];
        }

        return $revisions;
    }

    public function rollbackToRevision(int $layoutId, int $revisionId): bool
    {
        $revision = $this->entityStore->findOneBy(LayoutRevision::class, ['id' => $revisionId, 'layout_id' => $layoutId]);
        if (!($revision instanceof LayoutRevision)) {
            return false;
        }

        $layout = $this->entityStore->find(PageLayout::class, $layoutId);
        if (!($layout instanceof PageLayout)) {
            return false;
        }

        $layout->layout_data = $revision->data_json;
        $layout->updated_at = date('Y-m-d H:i:s');
        $this->entityStore->save($layout);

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

    public function resolveLayout(string $pageType, ?string $specificKey = null, string $tenantId = 'default', string $theme = 'default'): ?array
    {
        if ($specificKey !== null && $specificKey !== '') {
            $specificLayout = $this->entityStore->findOneBy(PageLayout::class, [
                'slug' => $specificKey,
                'tenant_id' => $tenantId,
                'is_active' => 1,
            ]);
            if ($specificLayout instanceof PageLayout) {
                $decoded = json_decode((string)$specificLayout->layout_data, true);
                return [
                    'id' => (int)$specificLayout->id,
                    'name' => (string)$specificLayout->name,
                    'slug' => (string)$specificLayout->slug,
                    'page_type' => (string)($decoded['page_type'] ?? 'category_specific'),
                    'route_pattern' => (string)$specificLayout->route_pattern,
                    'layout_data' => $decoded,
                    'updated_at' => (string)$specificLayout->updated_at,
                ];
            }
        }

        $candidateSlugs = [$pageType, 'page_' . $pageType];
        if ($pageType === 'home') {
            $candidateSlugs[] = 'shell_global';
        }

        $bestLayout = null;
        foreach ($candidateSlugs as $candidateSlug) {
            $found = $this->entityStore->findOneBy(PageLayout::class, [
                'slug' => $candidateSlug,
                'tenant_id' => $tenantId,
                'theme' => $theme,
                'is_active' => 1,
            ]) ?? $this->entityStore->findOneBy(PageLayout::class, [
                'slug' => $candidateSlug,
                'tenant_id' => $tenantId,
                'is_active' => 1,
            ]);

            if ($found instanceof PageLayout) {
                if ($bestLayout === null || (string)$found->updated_at > (string)$bestLayout->updated_at || ((string)$found->updated_at === (string)$bestLayout->updated_at && (int)$found->id > (int)$bestLayout->id)) {
                    $bestLayout = $found;
                }
            }
        }

        if ($bestLayout instanceof PageLayout) {
            $decoded = json_decode((string)$bestLayout->layout_data, true);
            return [
                'id' => (int)$bestLayout->id,
                'name' => (string)$bestLayout->name,
                'slug' => (string)$bestLayout->slug,
                'page_type' => (string)($decoded['page_type'] ?? $pageType),
                'route_pattern' => (string)$bestLayout->route_pattern,
                'layout_data' => is_array($decoded) ? $decoded : [],
                'updated_at' => (string)$bestLayout->updated_at,
            ];
        }

        return [
            'id' => 0,
            'name' => $pageType,
            'slug' => $pageType,
            'page_type' => $pageType,
            'route_pattern' => '',
            'layout_data' => $this->getDefaultLayoutForPageType($pageType),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
    }

    public function getDefaultLayoutForPageType(string $pageType): array
    {
        return DefaultPageLayoutProvider::get($pageType);
    }
}
