<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\View\Components\AbstractComponent;

class CategoryListComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'category-list';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'folder';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => __('components.navbar.categories'),
            'show_icons' => true,
            'show_subcategories' => true,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'show_icons' => 'boolean',
            'show_subcategories' => 'boolean',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $title = $this->sanitize($p['title']);
        $categories = $slots['categories'] ?? [];

        // Separate parent categories from subcategories
        $parentCategories = [];
        $subCategoriesMap = [];

        foreach ($categories as $cat) {
            $parentId = $cat->parent_id ?? null;
            if ($parentId === null || $parentId === 0) {
                $parentCategories[] = $cat;
            } else {
                $subCategoriesMap[$parentId][] = $cat;
            }
        }

        if (empty($parentCategories)) {
            $parentCategories = $categories;
        }

        $html = "<div class='card mb-6'>
            <h2 class='text-2xl mb-4 flex items--center gap--sm'>
                <i class='fa-solid fa-folder-tree text-brand-600'></i>
                <span>{$title}</span>
            </h2>
            <div class='flex flex--column gap--md'>";

        foreach ($parentCategories as $cat) {
            $catId = $cat->id ?? 0;
            $catName = $this->sanitize($cat->name ?? '');
            $catSlug = $this->sanitize($cat->slug ?? '');
            $desc = $this->sanitize($cat->description ?? '');
            $rawIcon = $this->sanitize($cat->icon ?? 'fa-folder');
            $layoutType = $cat->layout_type ?? 'large';

            $iconMarkup = (str_starts_with($rawIcon, 'fa-') || str_contains($rawIcon, 'fa-'))
                ? "<i class='fa-solid " . htmlspecialchars($rawIcon) . " text-brand-600'></i>"
                : "<span class='text-[18px]'>{$rawIcon}</span>";

            $catUrl = function_exists('route') ? route('category_show', ['slug' => $catSlug]) : site_url('/category/' . $catSlug);
            $paddingClass = $layoutType === 'compact' ? 'p-3' : 'p-5';
            $titleSize = $layoutType === 'compact' ? 'text-md font-bold' : 'text-xl font-bold';

            $html .= "<div class='card card--hoverable card--glass {$paddingClass} flex flex--column gap--sm'>
                <div class='flex items--center gap--md'>
                    <div class='category-icon text-3xl flex items--center justify--center rounded-circle p-2 bg-primary-soft'>
                        {$iconMarkup}
                    </div>
                    <div class='flex-grow'>
                        <h3 class='{$titleSize} mb-1'>
                            <a href='{$catUrl}' class='text-primary hover:underline'>{$catName}</a>
                        </h3>
                        " . (!empty($desc) ? "<p class='text-sm text-muted mb-0'>{$desc}</p>" : "") . "
                    </div>
                </div>";

            // Render subcategories if any exist
            if (!empty($subCategoriesMap[$catId])) {
                $html .= "<div class='subcategories-list flex flex--wrap gap--xs mt-2 pl-6 border-left border-primary'>";
                foreach ($subCategoriesMap[$catId] as $subCat) {
                    $subName = $this->sanitize($subCat->name ?? '');
                    $subSlug = $this->sanitize($subCat->slug ?? '');
                    $subIcon = $this->sanitize($subCat->icon ?? '🏷️');
                    $subUrl = function_exists('route') ? route('category_show', ['slug' => $subSlug]) : site_url('/category/' . $subSlug);

                    $html .= "<a href='{$subUrl}' class='badge badge--ghost hover:badge--primary text-xs flex items--center gap--xs'>
                        <span>{$subIcon}</span>
                        <span>{$subName}</span>
                    </a>";
                }
                $html .= "</div>";
            }

            $html .= "</div>";
        }

        $html .= "</div></div>";
        return $html;
    }
}
