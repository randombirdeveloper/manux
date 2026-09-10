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

        $pageTypeLayout = $this->entityStore->findOneBy(PageLayout::class, [
            'slug' => $pageType,
            'tenant_id' => $tenantId,
            'is_active' => 1,
        ]);
        if ($pageTypeLayout instanceof PageLayout) {
            $decoded = json_decode((string)$pageTypeLayout->layout_data, true);
            return [
                'id' => (int)$pageTypeLayout->id,
                'name' => (string)$pageTypeLayout->name,
                'slug' => (string)$pageTypeLayout->slug,
                'page_type' => (string)($decoded['page_type'] ?? $pageType),
                'route_pattern' => (string)$pageTypeLayout->route_pattern,
                'layout_data' => $decoded,
                'updated_at' => (string)$pageTypeLayout->updated_at,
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
        return match ($pageType) {
            'header' => [
                'sections' => [
                    [
                        'id' => 'sec-header',
                        'settings' => ['background' => 'transparent', 'full_width' => true],
                        'rows' => [
                            [
                                'id' => 'row-header',
                                'columns' => [
                                    [
                                        'id' => 'col-header',
                                        'widgets' => [
                                            ['id' => 'w-header', 'component' => 'header', 'props' => []],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'footer' => [
                'sections' => [
                    [
                        'id' => 'sec-footer',
                        'settings' => ['background' => 'transparent', 'full_width' => true],
                        'rows' => [
                            [
                                'id' => 'row-footer',
                                'columns' => [
                                    [
                                        'id' => 'col-footer',
                                        'widgets' => [
                                            ['id' => 'w-footer', 'component' => 'footer', 'props' => []],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'category_detail', 'category_specific' => [
                'sections' => [
                    [
                        'id' => 'sec-category-main',
                        'settings' => ['background' => 'transparent', 'full_width' => false],
                        'rows' => [
                            [
                                'id' => 'row-cat-breadcrumb',
                                'columns' => [
                                    [
                                        'id' => 'col-cat-breadcrumb',
                                        'widgets' => [
                                            ['id' => 'w-breadcrumb', 'component' => 'breadcrumb', 'props' => []],
                                        ],
                                    ],
                                ],
                            ],
                            [
                                'id' => 'row-cat-body',
                                'columns' => [
                                    [
                                        'id' => 'col-cat-content',
                                        'settings' => ['span' => 8],
                                        'widgets' => [
                                            ['id' => 'w-cat-header', 'component' => 'category-header', 'props' => []],
                                            ['id' => 'w-subcategories', 'component' => 'category-list', 'props' => ['scope' => 'subcategories', 'show_icons' => true]],
                                            ['id' => 'w-pinned-threads', 'component' => 'pinned-threads', 'props' => []],
                                            ['id' => 'w-cat-threads', 'component' => 'thread-list', 'props' => ['category_id' => 0, 'exclude_pinned' => true, 'limit' => 20]],
                                        ],
                                    ],
                                    [
                                        'id' => 'col-cat-sidebar',
                                        'settings' => ['span' => 4],
                                        'widgets' => [
                                            ['id' => 'w-cat-search', 'component' => 'search-box', 'props' => []],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'id' => 'sec-category-stats',
                        'settings' => ['background' => 'transparent', 'full_width' => false],
                        'rows' => [
                            [
                                'id' => 'row-category-stats',
                                'columns' => [
                                    [
                                        'id' => 'col-category-stats',
                                        'widgets' => [
                                            ['id' => 'w-category-stats', 'component' => 'forum-stats', 'props' => ['scope' => 'global']],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'categories_index' => [
                'sections' => [
                    [
                        'id' => 'sec-categories-main',
                        'settings' => ['background' => 'transparent', 'full_width' => false],
                        'rows' => [
                            [
                                'id' => 'row-categories-breadcrumb',
                                'columns' => [
                                    [
                                        'id' => 'col-categories-breadcrumb',
                                        'widgets' => [
                                            ['id' => 'w-breadcrumb', 'component' => 'breadcrumb', 'props' => []],
                                        ],
                                    ],
                                ],
                            ],
                            [
                                'id' => 'row-categories',
                                'columns' => [
                                    [
                                        'id' => 'col-categories-content',
                                        'settings' => ['span' => 8],
                                        'widgets' => [
                                            ['id' => 'w-categories-all', 'component' => 'category-list', 'props' => ['scope' => 'all', 'show_icons' => true]],
                                        ],
                                    ],
                                    [
                                        'id' => 'col-categories-sidebar',
                                        'settings' => ['span' => 4],
                                        'widgets' => [
                                            ['id' => 'w-cat-index-search', 'component' => 'search-box', 'props' => []],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'id' => 'sec-categories-stats',
                        'settings' => ['background' => 'transparent', 'full_width' => false],
                        'rows' => [
                            [
                                'id' => 'row-categories-stats',
                                'columns' => [
                                    [
                                        'id' => 'col-categories-stats',
                                        'widgets' => [
                                            ['id' => 'w-categories-stats', 'component' => 'forum-stats', 'props' => ['scope' => 'global']],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'threads_index' => [
                'sections' => [
                    [
                        'id' => 'sec-threads-main',
                        'settings' => ['background' => 'transparent', 'full_width' => false],
                        'rows' => [
                            [
                                'id' => 'row-threads-breadcrumb',
                                'columns' => [
                                    [
                                        'id' => 'col-threads-breadcrumb',
                                        'widgets' => [
                                            ['id' => 'w-breadcrumb', 'component' => 'breadcrumb', 'props' => []],
                                        ],
                                    ],
                                ],
                            ],
                            [
                                'id' => 'row-threads-body',
                                'columns' => [
                                    [
                                        'id' => 'col-threads-content',
                                        'settings' => ['span' => 8],
                                        'widgets' => [
                                            ['id' => 'w-threads-list', 'component' => 'thread-list', 'props' => ['limit' => 20, 'show_filters' => true]],
                                        ],
                                    ],
                                    [
                                        'id' => 'col-threads-sidebar',
                                        'settings' => ['span' => 4],
                                        'widgets' => [
                                            ['id' => 'w-threads-search', 'component' => 'search-box', 'props' => []],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'id' => 'sec-threads-stats',
                        'settings' => ['background' => 'transparent', 'full_width' => false],
                        'rows' => [
                            [
                                'id' => 'row-threads-stats',
                                'columns' => [
                                    [
                                        'id' => 'col-threads-stats',
                                        'widgets' => [
                                            ['id' => 'w-threads-stats', 'component' => 'forum-stats', 'props' => ['scope' => 'global']],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'thread_detail' => [
                'sections' => [
                    [
                        'id' => 'sec-thread-detail',
                        'settings' => ['background' => 'transparent', 'full_width' => false],
                        'rows' => [
                            [
                                'id' => 'row-thread-detail-breadcrumb',
                                'columns' => [
                                    [
                                        'id' => 'col-thread-detail-breadcrumb',
                                        'widgets' => [
                                            ['id' => 'w-breadcrumb', 'component' => 'breadcrumb', 'props' => []],
                                        ],
                                    ],
                                ],
                            ],
                            [
                                'id' => 'row-thread-detail-body',
                                'columns' => [
                                    [
                                        'id' => 'col-thread-content',
                                        'settings' => ['span' => 8],
                                        'widgets' => [
                                            ['id' => 'w-thread-header', 'component' => 'thread-header', 'props' => []],
                                            ['id' => 'w-post-list', 'component' => 'post-list', 'props' => []],
                                            ['id' => 'w-reply-editor', 'component' => 'reply-editor', 'props' => []],
                                        ],
                                    ],
                                    [
                                        'id' => 'col-thread-sidebar',
                                        'settings' => ['span' => 4],
                                        'widgets' => [
                                            ['id' => 'w-thread-search', 'component' => 'search-box', 'props' => []],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'id' => 'sec-thread-stats',
                        'settings' => ['background' => 'transparent', 'full_width' => false],
                        'rows' => [
                            [
                                'id' => 'row-thread-stats',
                                'columns' => [
                                    [
                                        'id' => 'col-thread-stats',
                                        'widgets' => [
                                            ['id' => 'w-thread-stats', 'component' => 'forum-stats', 'props' => ['scope' => 'global']],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            default => [
                'sections' => [
                    [
                        'id' => 'sec-hero',
                        'settings' => ['background' => 'transparent', 'full_width' => false],
                        'rows' => [
                            [
                                'id' => 'row-hero',
                                'columns' => [
                                    [
                                        'id' => 'col-hero',
                                        'widgets' => [
                                            [
                                                'id' => 'w-hero',
                                                'component' => 'hero',
                                                'props' => ['align' => 'left'],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'id' => 'sec-overview',
                        'settings' => ['background' => 'transparent', 'full_width' => false],
                        'rows' => [[
                            'id' => 'row-overview',
                            'columns' => [[
                                'id' => 'col-overview',
                                'widgets' => [[
                                    'id' => 'w-overview',
                                    'component' => 'forum-overview',
                                    'props' => ['mode' => 'tabs'],
                                ]],
                            ]],
                        ]],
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
                                        'settings' => ['span' => 8, 'span_wide' => 8],
                                        'widgets' => [
                                            [
                                                'id' => 'w-categories',
                                                'component' => 'category-list',
                                                'props' => ['show_icons' => true, 'show_subcategories' => true, 'columns' => 1, 'layout' => 'list'],
                                            ],
                                        ],
                                    ],
                                    [
                                        'id' => 'col-sidebar',
                                        'settings' => ['span' => 4, 'span_wide' => 4],
                                        'widgets' => [
                                            [
                                                'id' => 'w-announcement',
                                                'component' => 'announcement',
                                                'props' => [
                                                    'title' => 'Topluluk Duyurusu',
                                                    'content' => 'Topluluğumuza hoş geldiniz! Yeni tartışmalara katılabilir, deneyimlerinizi paylaşabilir ve sorularınızı sorabilirsiniz.',
                                                    'badge' => 'Duyuru',
                                                ],
                                            ],
                                            [
                                                'id' => 'w-active-members',
                                                'component' => 'active-members',
                                                'props' => [
                                                    'title' => 'Topluluk Üyeleri',
                                                    'limit' => 12,
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'id' => 'sec-forum-stats',
                        'settings' => ['background' => 'transparent', 'full_width' => false],
                        'rows' => [
                            [
                                'id' => 'row-forum-stats',
                                'columns' => [
                                    [
                                        'id' => 'col-forum-stats',
                                        'widgets' => [
                                            [
                                                'id' => 'w-forum-stats',
                                                'component' => 'forum-stats',
                                                'props' => ['scope' => 'global', 'columns' => 4],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        };
    }
}
