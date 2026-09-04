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
        if ($layout === null) {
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
        if ($layout === null) {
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
        if ($layout === null) {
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
        if ($revision === null) {
            return false;
        }

        $layout = $this->entityStore->find(PageLayout::class, $layoutId);
        if ($layout === null) {
            return false;
        }

        $layout->layout_data = $revision->data_json ?? $revision->layout_data ?? '';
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
        return [
            'sections' => [
                [
                    'id' => 'sec-hero',
                    'settings' => ['background' => 'glass', 'full_width' => false],
                    'rows' => [
                        [
                            'id' => 'row-1',
                            'columns' => [
                                [
                                    'id' => 'col-1',
                                    'widgets' => [
                                        [
                                            'id' => 'w-hero',
                                            'component' => 'hero',
                                            'props' => [],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    'id' => 'sec-main',
                    'settings' => ['background' => 'transparent', 'full_width' => false],
                    'rows' => [
                        [
                            'id' => 'row-main',
                            'columns' => [
                                [
                                    'id' => 'col-content',
                                    'widgets' => [
                                        [
                                            'id' => 'w-categories',
                                            'component' => 'category-list',
                                            'props' => [],
                                        ],
                                        [
                                            'id' => 'w-threads',
                                            'component' => 'thread-list',
                                            'props' => ['limit' => 10],
                                        ],
                                    ],
                                ],
                                [
                                    'id' => 'col-sidebar',
                                    'widgets' => [
                                        [
                                            'id' => 'w-search',
                                            'component' => 'search-box',
                                            'props' => [],
                                        ],
                                        [
                                            'id' => 'w-poll',
                                            'component' => 'poll-widget',
                                            'props' => [],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
