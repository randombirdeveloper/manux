<?php

declare(strict_types=1);

namespace App\Application\Admin\Categories;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Category;
use App\Domain\Entities\CategoryRoleAccess;

final class CategoryCommandService
{
    public function __construct(private readonly EntityStoreInterface $entities)
    {
    }

    public function create(CategoryWriteData $data): Category
    {
        return $this->entities->transactional(function () use ($data): Category {
            $category = new Category();
            $this->applyWriteData($category, $data, true);
            $this->entities->persist($category);
            $this->entities->flush();

            if ($category->id !== null) {
                $this->replaceRoles($category->id, $data->roles);
                $this->entities->flush();
            }

            return $category;
        });
    }

    public function update(int $categoryId, CategoryWriteData $data): ?Category
    {
        return $this->entities->transactional(function () use ($categoryId, $data): ?Category {
            $category = $this->entities->find(Category::class, $categoryId);
            if (!$category instanceof Category) {
                return null;
            }

            $this->applyWriteData($category, $data, false);
            $this->entities->persist($category);
            if ($data->rolesWereProvided) {
                $this->replaceRoles($categoryId, $data->roles);
            }
            $this->entities->flush();
            return $category;
        });
    }

    public function updateParent(int $categoryId, ?int $parentId): bool
    {
        return $this->entities->transactional(function () use ($categoryId, $parentId): bool {
            $category = $this->entities->find(Category::class, $categoryId);
            if (!$category instanceof Category || !$this->canAssignParent($categoryId, $parentId)) {
                return false;
            }

            $category->parent_id = $parentId;
            $this->entities->persist($category);
            $this->entities->flush();
            return true;
        });
    }

    public function reorder(array $orderIds, array $parentMap): bool
    {
        if ($orderIds === []) {
            return false;
        }

        return $this->entities->transactional(function () use ($orderIds, $parentMap): bool {
            $position = 1;
            foreach ($orderIds as $rawId) {
                $categoryId = (int)$rawId;
                $category = $this->entities->find(Category::class, $categoryId);
                if (!$category instanceof Category) {
                    continue;
                }

                $category->order_position = $position++;
                if (array_key_exists($categoryId, $parentMap)) {
                    $parentId = (int)$parentMap[$categoryId];
                    $normalizedParentId = $parentId > 0 ? $parentId : null;
                    if ($this->canAssignParent($categoryId, $normalizedParentId)) {
                        $category->parent_id = $normalizedParentId;
                    }
                }
                $this->entities->persist($category);
            }
            $this->entities->flush();
            return true;
        });
    }

    public function move(int $categoryId, string $direction): void
    {
        $this->entities->transactional(function () use ($categoryId, $direction): void {
            $category = $this->entities->find(Category::class, $categoryId);
            if (!$category instanceof Category) {
                return;
            }

            $siblings = array_filter(
                $this->entities->findAll(Category::class),
                static function (Category $candidate) use ($category): bool {
                    if ($category->parent_id === null || $category->parent_id === 0) {
                        return $candidate->parent_id === null || $candidate->parent_id === 0;
                    }
                    return (int)$candidate->parent_id === (int)$category->parent_id;
                }
            );
            usort($siblings, static fn(Category $left, Category $right): int => $left->order_position <=> $right->order_position);

            $index = array_search($categoryId, array_map(static fn(Category $item): ?int => $item->id, $siblings), true);
            if (!is_int($index)) {
                return;
            }

            $targetIndex = $direction === 'up' ? $index - 1 : $index + 1;
            $other = $siblings[$targetIndex] ?? null;
            if (!$other instanceof Category) {
                return;
            }

            $currentPosition = $category->order_position;
            $category->order_position = $other->order_position;
            $other->order_position = $currentPosition;
            if ($category->order_position === $other->order_position) {
                if ($direction === 'up') {
                    $category->order_position = max(1, $category->order_position - 1);
                } else {
                    $other->order_position = $category->order_position + 1;
                }
            }

            $this->entities->persist($category);
            $this->entities->persist($other);
            $this->entities->flush();
        });
    }

    public function bulk(string $action, array $ids, array $parameters): void
    {
        $this->entities->transactional(function () use ($action, $ids, $parameters): void {
            foreach (array_unique(array_map('intval', $ids)) as $categoryId) {
                $category = $this->entities->find(Category::class, $categoryId);
                if (!$category instanceof Category) {
                    continue;
                }

                if ($action === 'activate' || $action === 'deactivate') {
                    $category->is_active = $action === 'activate';
                    $this->entities->persist($category);
                    continue;
                }

                if ($action === 'delete') {
                    $this->deleteWithinTransaction($category, (string)($parameters['delete_mode'] ?? 'reassign'));
                    continue;
                }

                if ($action === 'set_parent') {
                    $rawParentId = (int)($parameters['target_parent_id'] ?? 0);
                    $parentId = $rawParentId > 0 ? $rawParentId : null;
                    if ($this->canAssignParent($categoryId, $parentId)) {
                        $category->parent_id = $parentId;
                        $this->entities->persist($category);
                    }
                    continue;
                }

                if ($action === 'set_roles') {
                    $accessType = (string)($parameters['target_access_type'] ?? 'whitelist');
                    if (in_array($accessType, ['whitelist', 'blacklist'], true)) {
                        $category->access_type = $accessType;
                        $this->entities->persist($category);
                    }
                    $this->replaceRoles($categoryId, (array)($parameters['target_roles'] ?? []));
                }
            }
            $this->entities->flush();
        });
    }

    public function delete(int $categoryId, string $mode): void
    {
        $this->entities->transactional(function () use ($categoryId, $mode): void {
            $category = $this->entities->find(Category::class, $categoryId);
            if (!$category instanceof Category) {
                return;
            }
            $this->deleteWithinTransaction($category, $mode);
            $this->entities->flush();
        });
    }

    private function deleteWithinTransaction(Category $category, string $mode): void
    {
        if ($mode === 'cascade') {
            $this->cascadeDelete((int)$category->id, []);
            return;
        }

        foreach ($this->entities->findBy(Category::class, ['parent_id' => $category->id]) as $child) {
            if ($child instanceof Category) {
                $child->parent_id = $category->parent_id;
                $this->entities->persist($child);
            }
        }
        $this->entities->remove($category);
    }

    private function cascadeDelete(int $categoryId, array $visited): void
    {
        if (isset($visited[$categoryId])) {
            return;
        }
        $visited[$categoryId] = true;

        foreach ($this->entities->findBy(Category::class, ['parent_id' => $categoryId]) as $child) {
            if ($child instanceof Category && $child->id !== null) {
                $this->cascadeDelete($child->id, $visited);
            }
        }

        $category = $this->entities->find(Category::class, $categoryId);
        if ($category instanceof Category) {
            $this->entities->remove($category);
        }
    }

    private function replaceRoles(int $categoryId, array $roles): void
    {
        foreach ($this->entities->findBy(CategoryRoleAccess::class, ['category_id' => $categoryId]) as $access) {
            $this->entities->remove($access);
        }

        foreach (array_unique(array_map(static fn(mixed $role): string => trim((string)$role), $roles)) as $role) {
            if ($role === '') {
                continue;
            }
            $access = new CategoryRoleAccess();
            $access->category_id = $categoryId;
            $access->role = $role;
            $this->entities->persist($access);
        }
    }

    private function applyWriteData(Category $category, CategoryWriteData $data, bool $creating): void
    {
        if ($creating || $data->name !== '') {
            $category->name = $data->name;
        }
        if ($creating || $data->slug !== null) {
            $category->slug = $this->normalizeSlug($data->slug ?? $category->name);
        }
        $category->description = $data->description;

        if ($data->parentId === null || $this->canAssignParent((int)($category->id ?? 0), $data->parentId)) {
            $category->parent_id = $data->parentId;
        }
        if ($creating || $data->icon !== null) {
            $category->icon = $data->icon ?? 'fa-folder';
        }
        if ($data->imageWasProvided) {
            $category->image = $data->image;
        }
        if ($creating || $data->iconType !== null) {
            $category->icon_type = $data->iconType ?? 'emoji';
        }
        if ($creating || $data->layoutType !== null) {
            $category->layout_type = $data->layoutType ?? 'large';
        }
        if ($creating || $data->orderPosition !== null) {
            $category->order_position = $data->orderPosition ?? 0;
        }
        if ($creating || $data->accessType !== null) {
            $category->access_type = in_array($data->accessType, ['whitelist', 'blacklist'], true)
                ? $data->accessType
                : 'whitelist';
        }
        $category->is_active = $data->active;
    }

    private function normalizeSlug(string $source): string
    {
        $characters = ['İ'=>'i', 'I'=>'i', 'ı'=>'i', 'Ğ'=>'g', 'ğ'=>'g', 'Ü'=>'u', 'ü'=>'u', 'Ş'=>'s', 'ş'=>'s', 'Ö'=>'o', 'ö'=>'o', 'Ç'=>'c', 'ç'=>'c'];
        $normalized = strtr($source, $characters);
        return strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $normalized), '-'));
    }

    private function canAssignParent(int $categoryId, ?int $parentId): bool
    {
        if ($parentId === null) {
            return true;
        }
        if ($parentId === $categoryId) {
            return false;
        }

        $visited = [];
        $currentId = $parentId;
        while ($currentId > 0 && !isset($visited[$currentId])) {
            if ($currentId === $categoryId) {
                return false;
            }
            $visited[$currentId] = true;
            $parent = $this->entities->find(Category::class, $currentId);
            if (!$parent instanceof Category) {
                return false;
            }
            if ($parent->parent_id === null) {
                return true;
            }
            $currentId = (int)$parent->parent_id;
        }

        return $currentId === 0;
    }
}
