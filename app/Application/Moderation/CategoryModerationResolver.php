<?php

declare(strict_types=1);

namespace App\Application\Moderation;

use App\Domain\Entities\Category;
use App\Domain\Entities\CategoryModerator;
use App\Domain\Repositories\CategoryModeratorRepositoryInterface;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;

final class CategoryModerationResolver
{
    public function __construct(
        private readonly CategoryModeratorRepositoryInterface $categoryModerators,
        private readonly ?CategoryRepositoryInterface $categories = null
    ) {
    }

    public function canModerateCategory(int $userId, int $categoryId, bool $hasGlobalScope): bool
    {
        if ($hasGlobalScope) {
            return true;
        }

        $assignments = $this->categoryModerators->findByUser($userId);
        if (empty($assignments)) {
            return false;
        }

        $category = $this->categories?->find($categoryId);
        if (!$category instanceof Category) {
            return false;
        }

        $ancestorIds = $this->getCategoryAncestorIds($categoryId);

        foreach ($assignments as $assignment) {
            if (!$assignment instanceof CategoryModerator) {
                continue;
            }

            if ($assignment->category_id === $categoryId) {
                return true;
            }

            if ($assignment->include_descendants && in_array($assignment->category_id, $ancestorIds, true)) {
                return true;
            }
        }

        return false;
    }

    public function getModeratedCategoryIds(int $userId, bool $hasGlobalScope): array
    {
        if ($hasGlobalScope) {
            $all = $this->categories?->findAll() ?? [];
            return array_map(static fn (Category $c): int => (int)$c->id, $all);
        }

        $assignments = $this->categoryModerators->findByUser($userId);
        $result = [];

        foreach ($assignments as $assignment) {
            if (!$assignment instanceof CategoryModerator) {
                continue;
            }

            $result[] = $assignment->category_id;

            if ($assignment->include_descendants) {
                $descendants = $this->getCategoryDescendantIds($assignment->category_id);
                $result = array_merge($result, $descendants);
            }
        }

        return array_values(array_unique(array_filter($result, static fn (int $id): bool => $id > 0)));
    }

    public function getCategoryAncestorIds(int $categoryId): array
    {
        $ancestors = [];
        $currentId = $categoryId;

        while ($currentId > 0) {
            $cat = $this->categories?->find($currentId);
            if (!$cat instanceof Category || $cat->parent_id === null || (int)$cat->parent_id <= 0) {
                break;
            }
            $parentId = (int)$cat->parent_id;
            if (in_array($parentId, $ancestors, true)) {
                break;
            }
            $ancestors[] = $parentId;
            $currentId = $parentId;
        }

        return $ancestors;
    }

    public function getCategoryDescendantIds(int $categoryId): array
    {
        $descendants = [];
        $children = $this->categories?->findBy(['parent_id' => $categoryId]) ?? [];

        foreach ($children as $child) {
            if ($child instanceof Category && $child->id !== null) {
                $childId = (int)$child->id;
                $descendants[] = $childId;
                $sub = $this->getCategoryDescendantIds($childId);
                $descendants = array_merge($descendants, $sub);
            }
        }

        return $descendants;
    }
}
