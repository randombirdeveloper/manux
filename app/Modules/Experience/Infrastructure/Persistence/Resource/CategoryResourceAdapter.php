<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence\Resource;

use App\Database\MemoryPdo;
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
    private PDO|MemoryPdo|null $pdo;

    public function __construct(
        ?CategorySlugAliasRepositoryInterface $aliasRepo = null,
        ?CategorySlugService $slugService = null,
        PDO|MemoryPdo|null $pdo = null
    ) {
        $this->aliasRepo = $aliasRepo;
        $this->slugService = $slugService;
        $this->pdo = $pdo;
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
        $pdo = $this->getPdo();
        $stmt = $pdo->prepare('SELECT id, name, slug, parent_id, order_position, is_active FROM categories ORDER BY order_position ASC, id ASC');
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'categories' => $rows,
        ];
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

        $before = $this->readWithPdo($pdo);
        $items = array_key_exists('categories', $mutations) ? (array)$mutations['categories'] : $mutations;
        $aliasRepo = $this->getAliasRepo($pdo);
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

            $curStmt = $pdo->prepare('SELECT id, name, slug, parent_id, order_position, is_active FROM categories WHERE id = ? LIMIT 1');
            $curStmt->execute([$catId]);
            $current = $curStmt->fetch(PDO::FETCH_ASSOC);
            if (!$current) {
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

            $upd = $pdo->prepare('UPDATE categories SET name = ?, slug = ?, parent_id = ?, order_position = ?, is_active = ?, updated_at = ? WHERE id = ?');
            $upd->execute([$newName, $newSlug, $newParentId, $newOrder, $newActive, $now, $catId]);
        }

        $after = $this->readWithPdo($pdo);
        $this->recordTreeRevision($pdo, $tenantId, $userId, $before['categories'], $after['categories'], $now);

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

        $now = date('Y-m-d H:i:s');
        $upd = $pdo->prepare('UPDATE categories SET name = ?, slug = ?, parent_id = ?, order_position = ?, is_active = ?, updated_at = ? WHERE id = ?');
        foreach ($categories as $cat) {
            $catId = (int)($cat['id'] ?? 0);
            if ($catId <= 0) {
                continue;
            }
            $upd->execute([
                $cat['name'],
                $cat['slug'],
                $cat['parent_id'],
                (int)($cat['order_position'] ?? 0),
                !empty($cat['is_active']) ? 1 : 0,
                $now,
                $catId,
            ]);
        }
    }

    private function recordTreeRevision(PDO|MemoryPdo $pdo, string $tenantId, int $userId, array $before, array $after, string $now): void
    {
        $stateStmt = $pdo->prepare('SELECT tree_version FROM category_tree_state WHERE tenant_id = ? LIMIT 1');
        $stateStmt->execute([$tenantId]);
        $curVer = $stateStmt->fetchColumn();

        if ($curVer === false) {
            $ins = $pdo->prepare('INSERT INTO category_tree_state (tenant_id, tree_version, updated_at) VALUES (?, 1, ?)');
            $ins->execute([$tenantId, $now]);
            $curVer = 1;
        } else {
            $curVer = (int)$curVer;
        }

        $nextVer = $curVer + 1;
        $updState = $pdo->prepare('UPDATE category_tree_state SET tree_version = ?, updated_at = ? WHERE tenant_id = ?');
        $updState->execute([$nextVer, $now, $tenantId]);

        $insRev = $pdo->prepare('INSERT INTO category_tree_revisions (tenant_id, release_id, tree_version, author_id, snapshot_before_json, snapshot_after_json, created_at) VALUES (?, NULL, ?, ?, ?, ?, ?)');
        $insRev->execute([
            $tenantId,
            $nextVer,
            $userId,
            json_encode($before, JSON_UNESCAPED_UNICODE),
            json_encode($after, JSON_UNESCAPED_UNICODE),
            $now,
        ]);
    }

    private function readWithPdo(PDO|MemoryPdo $pdo): array
    {
        $stmt = $pdo->prepare('SELECT id, name, slug, parent_id, order_position, is_active FROM categories ORDER BY order_position ASC, id ASC');
        $stmt->execute();
        return [
            'categories' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
        ];
    }

    private function getAliasRepo(PDO|MemoryPdo $pdo): CategorySlugAliasRepositoryInterface
    {
        if ($this->aliasRepo !== null) {
            return $this->aliasRepo;
        }
        return new DatabaseCategorySlugAliasRepository($pdo);
    }

    private function getSlugService(CategorySlugAliasRepositoryInterface $aliasRepo): CategorySlugService
    {
        if ($this->slugService !== null) {
            return $this->slugService;
        }
        return new CategorySlugService($aliasRepo);
    }

    private function getPdo(): PDO|MemoryPdo
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }
        if (function_exists('app') && app()->has(\App\Database\Connection::class)) {
            return app(\App\Database\Connection::class)->getPdo();
        }
        return \App\Database\Connection::getSharedInstance()?->getPdo() ?? (new \App\Database\Connection())->getPdo();
    }
}
