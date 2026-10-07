<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence\Resource;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Exceptions\ValidationException;
use App\Modules\Experience\Application\Resource\ResourceAdapterInterface;
use App\Modules\Forum\Domain\Repository\CategorySlugAliasRepositoryInterface;
use App\Modules\Forum\Infrastructure\Persistence\DatabaseCategorySlugAliasRepository;
use App\Services\CategorySlugService;
use PDO;

class CategoryResourceAdapter implements ResourceAdapterInterface
{
    private ?CategorySlugAliasRepositoryInterface $aliasRepo;
    private ?CategorySlugService $slugService;
    private ?Connection $connection;

    public function __construct(
        ?CategorySlugAliasRepositoryInterface $aliasRepo = null,
        ?CategorySlugService $slugService = null,
        Connection|PDO|MemoryPdo|null $connectionOrPdo = null
    ) {
        $this->aliasRepo = $aliasRepo;
        $this->slugService = $slugService;
        if ($connectionOrPdo instanceof Connection) {
            $this->connection = $connectionOrPdo;
        } elseif ($connectionOrPdo instanceof PDO || $connectionOrPdo instanceof MemoryPdo) {
            $this->connection = new Connection($connectionOrPdo);
        } else {
            $this->connection = null;
        }
    }

    public function getResourceType(): string
    {
        return 'category';
    }

    public function getRequiredPermission(): string
    {
        return 'category.edit';
    }

    public function read(string $tenantId, string $theme): array
    {
        return $this->readWithConnection($this->resolveConnection());
    }

    public function validate(array $mutations, string $tenantId, string $theme): array
    {
        $errors = [];
        $items = $mutations['categories'] ?? $mutations;

        if (!is_array($items)) {
            return ['Category mutations must be an array.'];
        }

        $allCategories = $this->read($tenantId, $theme)['categories'];
        $parentMap = [];
        foreach ($allCategories as $cat) {
            $parentMap[(int)$cat['id']] = $cat['parent_id'] !== null ? (int)$cat['parent_id'] : null;
        }

        foreach ($items as $idx => $mut) {
            if (!is_array($mut)) {
                $errors[] = "Category mutation at index {$idx} must be an object.";
                continue;
            }

            $catId = (int)($mut['id'] ?? 0);
            if ($catId <= 0) {
                continue;
            }

            if (array_key_exists('parent_id', $mut)) {
                $parentId = $mut['parent_id'] !== null && $mut['parent_id'] !== '' && (int)$mut['parent_id'] > 0
                    ? (int)$mut['parent_id']
                    : null;

                if ($parentId === $catId) {
                    $errors[] = "Category {$catId} cannot be its own parent.";
                } elseif ($parentId !== null) {
                    $parentMap[$catId] = $parentId;
                    $visited = [$catId => true];
                    $current = $parentId;
                    $depth = 1;
                    while ($current !== null) {
                        if (isset($visited[$current])) {
                            $errors[] = "Cyclic parent dependency detected for category {$catId}.";
                            break;
                        }
                        $visited[$current] = true;
                        $depth++;
                        if ($depth > 5) {
                            $errors[] = "Category hierarchy depth exceeds maximum allowed limit.";
                            break;
                        }
                        $current = $parentMap[$current] ?? null;
                    }
                }
            }
        }

        return $errors;
    }

    public function apply(PDO|MemoryPdo $pdo, string $tenantId, string $theme, int $userId, array $mutations): array
    {
        $errors = $this->validate($mutations, $tenantId, $theme);
        if (!empty($errors)) {
            throw new ValidationException(['category' => $errors]);
        }

        $conn = new Connection($pdo);
        $before = $this->readWithConnection($conn);
        $items = array_key_exists('categories', $mutations) ? (array)$mutations['categories'] : $mutations;
        $aliasRepo = $this->getAliasRepo($conn);
        $slugService = $this->getSlugService($aliasRepo);

        $now = date('Y-m-d H:i:s');
        foreach ($items as $mut) {
            if (!is_array($mut)) {
                continue;
            }
            $catId = (int)($mut['id'] ?? 0);
            if ($catId <= 0) {
                continue;
            }

            $current = (new QueryBuilder($conn))
                ->table('categories')
                ->select('id', 'name', 'slug', 'parent_id', 'order_position', 'is_active')
                ->where('id', '=', $catId)
                ->first();

            if (!is_array($current)) {
                continue;
            }

            $newName = $current['name'];
            $newSlug = $current['slug'];
            $newParentId = $current['parent_id'];
            $newOrder = (int)$current['order_position'];
            $newActive = $current['is_active'];

            if (array_key_exists('name', $mut) && !empty($mut['name'])) {
                $newName = is_string($mut['name']) ? $mut['name'] : (string)json_encode($mut['name'], JSON_UNESCAPED_UNICODE);
                if (!array_key_exists('slug', $mut)) {
                    $plainName = is_array($mut['name']) ? reset($mut['name']) : (string)$mut['name'];
                    $newSlug = $slugService->generateUniqueSlug((string)$plainName, $catId);
                }
            }

            if (array_key_exists('slug', $mut) && !empty($mut['slug'])) {
                $newSlug = CategorySlugService::slugify((string)$mut['slug']);
            }

            if ($newSlug !== $current['slug']) {
                $aliasRepo->recordAlias($catId, (string)$current['slug']);
            }

            if (array_key_exists('parent_id', $mut)) {
                $newParentId = $mut['parent_id'] !== null && $mut['parent_id'] !== '' && (int)$mut['parent_id'] > 0
                    ? (int)$mut['parent_id']
                    : null;
            }

            if (array_key_exists('order_position', $mut)) {
                $newOrder = (int)$mut['order_position'];
            }

            if (array_key_exists('is_active', $mut)) {
                $newActive = !empty($mut['is_active']) ? 1 : 0;
            }

            (new QueryBuilder($conn))
                ->table('categories')
                ->where('id', '=', $catId)
                ->update([
                    'name' => $newName,
                    'slug' => $newSlug,
                    'parent_id' => $newParentId,
                    'order_position' => $newOrder,
                    'is_active' => $newActive,
                    'updated_at' => $now,
                ]);
        }

        $after = $this->readWithConnection($conn);
        $this->recordTreeRevision($conn, $tenantId, $userId, $before['categories'], $after['categories'], $now);

        return [
            'before' => $before,
            'after' => $after,
        ];
    }

    public function rollback(PDO|MemoryPdo $pdo, string $tenantId, string $theme, int $userId, array $snapshotBefore): void
    {
        $categories = $snapshotBefore['categories'] ?? [];
        if (!is_array($categories) || empty($categories)) {
            return;
        }

        $conn = new Connection($pdo);
        $now = date('Y-m-d H:i:s');
        foreach ($categories as $cat) {
            $catId = (int)($cat['id'] ?? 0);
            if ($catId <= 0) {
                continue;
            }

            (new QueryBuilder($conn))
                ->table('categories')
                ->where('id', '=', $catId)
                ->update([
                    'name' => $cat['name'],
                    'slug' => $cat['slug'],
                    'parent_id' => $cat['parent_id'],
                    'order_position' => (int)($cat['order_position'] ?? 0),
                    'is_active' => !empty($cat['is_active']) ? 1 : 0,
                    'updated_at' => $now,
                ]);
        }
    }

    private function recordTreeRevision(Connection $conn, string $tenantId, int $userId, array $before, array $after, string $now): void
    {
        $state = (new QueryBuilder($conn))
            ->table('category_tree_state')
            ->select('tree_version')
            ->where('tenant_id', '=', $tenantId)
            ->first();

        if (!is_array($state) || !isset($state['tree_version'])) {
            $nextVer = 2;
            (new QueryBuilder($conn))->table('category_tree_state')->insert([
                'tenant_id' => $tenantId, 'tree_version' => $nextVer, 'updated_at' => $now,
            ]);
        } else {
            $nextVer = ((int)$state['tree_version']) + 1;
            (new QueryBuilder($conn))->table('category_tree_state')
                ->where('tenant_id', '=', $tenantId)
                ->update(['tree_version' => $nextVer, 'updated_at' => $now]);
        }

        (new QueryBuilder($conn))->table('category_tree_revisions')->insert([
            'tenant_id' => $tenantId,
            'release_id' => null,
            'tree_version' => $nextVer,
            'author_id' => $userId,
            'snapshot_before_json' => json_encode($before, JSON_UNESCAPED_UNICODE),
            'snapshot_after_json' => json_encode($after, JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
        ]);
    }

    private function readWithConnection(Connection $conn): array
    {
        $rows = (new QueryBuilder($conn))->table('categories')
            ->select('id', 'name', 'slug', 'parent_id', 'order_position', 'is_active')
            ->orderBy('order_position', 'asc')->orderBy('id', 'asc')->get();
        return ['categories' => is_array($rows) ? $rows : []];
    }

    private function getAliasRepo(Connection $conn): CategorySlugAliasRepositoryInterface
    {
        return $this->aliasRepo ?? new DatabaseCategorySlugAliasRepository($conn);
    }

    private function getSlugService(CategorySlugAliasRepositoryInterface $aliasRepo): CategorySlugService
    {
        return $this->slugService ?? new CategorySlugService($aliasRepo);
    }

    private function resolveConnection(): Connection
    {
        if ($this->connection !== null) {
            return $this->connection;
        }
        if (function_exists('app') && app()->has(Connection::class)) {
            return app(Connection::class);
        }
        return Connection::getSharedInstance() ?? new Connection();
    }
}
