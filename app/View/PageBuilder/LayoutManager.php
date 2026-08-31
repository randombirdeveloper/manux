<?php

declare(strict_types=1);

namespace App\View\PageBuilder;

use App\Application\Contracts\PageLayoutRepositoryInterface;
use App\Database\Connection;
use PDO;

class LayoutManager implements PageLayoutRepositoryInterface
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? new Connection();
    }

    public function saveLayout(string $name, string $slug, array $layoutData, string $routePattern = '', string $tenantId = 'default', int $authorId = 0): int
    {
        $pdo = $this->connection->getPdo();
        $json = json_encode($layoutData, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $upsert = $driver === 'sqlite'
            ? 'ON CONFLICT(slug, tenant_id) DO UPDATE SET name = excluded.name, route_pattern = excluded.route_pattern, layout_data = excluded.layout_data, updated_at = CURRENT_TIMESTAMP'
            : 'ON DUPLICATE KEY UPDATE name = VALUES(name), route_pattern = VALUES(route_pattern), layout_data = VALUES(layout_data), updated_at = CURRENT_TIMESTAMP';

        $stmt = $pdo->prepare("INSERT INTO page_layouts (name, slug, route_pattern, layout_data, tenant_id)
            VALUES (:name, :slug, :route, :data, :tenant_id) {$upsert}");
        if ($stmt !== false) {
            $stmt->execute([
                'name' => $name,
                'slug' => $slug,
                'route' => $routePattern,
                'data' => $json,
                'tenant_id' => $tenantId,
            ]);
        }

        $layout = $this->getLayoutBySlug($slug, $tenantId);
        $layoutId = (int)($layout['id'] ?? $pdo->lastInsertId());

        if ($layoutId > 0) {
            $this->createRevision($layoutId, $layoutData, $authorId);
        }

        return $layoutId;
    }

    public function getLayoutBySlug(string $slug, string $tenantId = 'default'): ?array
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("SELECT * FROM page_layouts WHERE slug = :slug AND tenant_id = :tenant_id");
        if ($stmt === false) {
            return null;
        }
        $stmt->execute(['slug' => $slug, 'tenant_id' => $tenantId]);
        $row = $stmt->fetch();

        if (!is_array($row)) {
            return null;
        }

        $row['layout_data'] = json_decode((string)($row['layout_data'] ?? ''), true, 512, JSON_THROW_ON_ERROR);
        return $row;
    }

    public function getAllLayouts(string $tenantId = 'default'): array
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("SELECT id, name, slug, route_pattern, is_active, updated_at FROM page_layouts WHERE tenant_id = :tenant_id ORDER BY name ASC");
        if ($stmt === false) {
            return [];
        }
        $stmt->execute(['tenant_id' => $tenantId]);
        return (array)$stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function deleteLayout(string $slug, string $tenantId = 'default'): bool
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("DELETE FROM page_layouts WHERE slug = :slug AND tenant_id = :tenant_id");
        if ($stmt === false) {
            return false;
        }
        return (bool)$stmt->execute(['slug' => $slug, 'tenant_id' => $tenantId]);
    }

    private function createRevision(int $layoutId, array $layoutData, int $authorId = 0): void
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("SELECT COALESCE(MAX(version), 0) + 1 FROM layout_revisions WHERE layout_id = :lid");
        $nextVersion = 1;
        if ($stmt !== false) {
            $stmt->execute(['lid' => $layoutId]);
            $nextVersion = (int)$stmt->fetchColumn();
        }

        $json = (string)json_encode($layoutData, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $ins = $pdo->prepare("INSERT INTO layout_revisions (layout_id, version, data_json, author_id) VALUES (:lid, :ver, :data, :author)");
        if ($ins !== false) {
            $ins->execute([
                'lid' => $layoutId,
                'ver' => $nextVersion,
                'data' => $json,
                'author' => $authorId,
            ]);
        }
    }

    public function getRevisions(int $layoutId): array
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("SELECT id, version, author_id, created_at FROM layout_revisions WHERE layout_id = :lid ORDER BY version DESC");
        if ($stmt === false) {
            return [];
        }
        $stmt->execute(['lid' => $layoutId]);
        return (array)$stmt->fetchAll(PDO::FETCH_ASSOC);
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
