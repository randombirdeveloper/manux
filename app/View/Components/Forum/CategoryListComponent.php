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
            'title' => '',
            'show_icons' => true,
            'show_subcategories' => true,
            'scope' => 'all',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'show_icons' => 'boolean',
            'show_subcategories' => 'boolean',
            'scope' => 'select:all,root,subcategories',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $widgetId = (string)($slots['widget_id'] ?? ($props['widget_id'] ?? uniqid('cl_', false)));
        $bodyId = "categories-section-body-{$widgetId}";

        $defaultTitle = (string)__('components.navbar.categories');
        $title = !empty($p['title']) ? $this->sanitize((string)$p['title']) : $defaultTitle;

        $categories = $slots['categories'] ?? [];
        $scope = (string)($p['scope'] ?? 'all');
        $curCatId = isset($slots['category']) ? (int)($slots['category']->id ?? ($slots['category']['id'] ?? 0)) : 0;

        if (empty($categories) || $scope === 'subcategories') {
            $provider = new \App\View\DataBinding\CategoryDataProvider();
            $categories = $provider->getData([
                'scope' => $scope,
                'current_category_id' => $curCatId,
            ]);
        }

        if (empty($categories) && $scope === 'subcategories') {
            return '';
        }

        $parentCategories = [];
        $subCategoriesMap = [];

        foreach ($categories as $cat) {
            $parentId = $cat->parent_id ?? null;
            if ($parentId === null || $parentId === 0 || $scope === 'subcategories') {
                $parentCategories[] = $cat;
            } else {
                $subCategoriesMap[$parentId][] = $cat;
            }
        }

        if (empty($parentCategories)) {
            $parentCategories = $categories;
        }

        $catsLabel = (string)__('components.navbar.categories');

        $html = "<div class='bg-dark-surface/60 backdrop-blur-md border border-white/10 rounded-2xl p-6 shadow-xl mb-6 w-full'>
            <div class='flex items-center justify-between mb-5'>
                <h2 class='text-2xl flex items-center gap-3 font-bold text-white tracking-tight m-0'>
                    <div class='w-8 h-8 rounded-lg bg-brand-600/10 border border-white/10 flex items-center justify-center text-brand-500 text-sm'>
                        <i class='fa-solid fa-folder-tree'></i>
                    </div>
                    <span>{$title}</span>
                </h2>
                <div class='flex items-center gap-2.5'>
                    <span class='text-xs font-semibold px-2.5 py-1 rounded-full bg-white/5 border border-white/5 text-dark-muted'>" . count($parentCategories) . " {$catsLabel}</span>
                    <button type='button' class='p-1.5 text-dark-muted hover:text-white rounded-lg hover:bg-white/5 transition-colors cursor-pointer' data-collapse-target='#{$bodyId}' data-collapse-storage='collapse_{$bodyId}' aria-expanded='true' aria-label='{$title}'>
                        <i class='fa-solid fa-chevron-up text-xs transition-transform duration-200'></i>
                    </button>
                </div>
            </div>
            <div id='{$bodyId}' class='flex flex-col gap-4 w-full'>";

        foreach ($parentCategories as $cat) {
            $catId = $cat->id ?? 0;
            $catName = $this->sanitize($cat->name ?? '');
            $catSlug = $this->sanitize($cat->slug ?? '');
            $desc = $this->sanitize($cat->description ?? '');
            $rawIcon = $this->sanitize($cat->icon ?? 'fa-folder');
            $layoutType = $cat->layout_type ?? 'large';

            $iconMarkup = (str_starts_with($rawIcon, 'fa-') || str_contains($rawIcon, 'fa-'))
                ? "<i class='fa-solid " . htmlspecialchars($rawIcon) . " text-brand-500'></i>"
                : "<span class='text-[18px]'>{$rawIcon}</span>";

            $catUrl = function_exists('route') ? route('categories.show', ['id' => $catId]) : site_url('/category/' . $catSlug);
            $paddingClass = $layoutType === 'compact' ? 'p-3.5' : 'p-5';
            $titleSize = $layoutType === 'compact' ? 'text-base font-bold' : 'text-lg font-bold';

            $html .= "<div class='group bg-white/[0.03] hover:bg-white/[0.05] border border-white/[0.06] hover:border-brand-500/15 rounded-xl {$paddingClass} transition-all duration-200 flex flex-col gap-3.5 w-full shadow-sm hover:shadow-md'>
                <div class='flex items-center justify-between gap-4'>
                    <div class='flex items-center gap-3.5 min-w-0 flex-1'>
                        <div class='text-2xl flex items-center justify-center rounded-xl p-3 bg-brand-600/10 text-brand-500 border border-white/10 shrink-0 group-hover:border-white/20 transition-colors'>
                            {$iconMarkup}
                        </div>
                        <div class='min-w-0 flex-1'>
                            <h3 class='{$titleSize} mb-0 leading-snug'>
                                <a href='{$catUrl}' class='text-white hover:text-brand-500 transition-colors'>{$catName}</a>
                            </h3>
                        </div>
                    </div>
                    <button type='button' class='p-1.5 text-dark-muted hover:text-white rounded-lg hover:bg-white/5 transition-colors cursor-pointer shrink-0' data-collapse-target='#category-body-{$catId}' data-collapse-storage='collapse_cat_{$catId}' aria-expanded='true' aria-label='Kategoriyi Daralt / Geni\xc5\x9flet'>
                        <i class='fa-solid fa-chevron-up text-xs transition-transform duration-200'></i>
                    </button>
                </div>
                <div id='category-body-{$catId}' class='flex flex-col gap-3 w-full transition-all duration-200'>";

            if (!empty($desc)) {
                $html .= "<p class='text-sm text-dark-muted mb-0 leading-relaxed'>{$desc}</p>";
            }

            if (!empty($subCategoriesMap[$catId])) {
                $html .= "<div class='flex flex-wrap gap-2 pt-1 pl-3 border-l-2 border-brand-500/15'>";
                foreach ($subCategoriesMap[$catId] as $subCat) {
                    $subName = $this->sanitize($subCat->name ?? '');
                    $subId = (int)($subCat->id ?? 0);
                    $subSlug = (string)($subCat->slug ?? $subId);
                    $rawSubIcon = (string)($subCat->icon ?? 'fa-folder');
                    $subIconMarkup = (str_starts_with($rawSubIcon, 'fa-') || str_contains($rawSubIcon, 'fa-'))
                        ? "<i class='fa-solid " . htmlspecialchars($rawSubIcon) . " text-[10px] text-brand-500 group-hover:text-white transition-colors'></i>"
                        : "<span class='text-[12px]'>" . htmlspecialchars($rawSubIcon) . "</span>";
                    $subUrl = function_exists('route') ? route('categories.show', ['id' => $subId]) : site_url('/category/' . $subSlug);

                    $html .= "<a href='{$subUrl}' class='group inline-flex items-center gap-1.5 py-1 px-2.5 text-xs font-medium rounded-lg bg-white/[0.04] text-dark-muted hover:bg-brand-600 hover:text-white border border-white/5 transition-all duration-150'>
                        {$subIconMarkup}
                        <span>{$subName}</span>
                    </a>";
                }
                $html .= "</div>";
            }

            $html .= "</div></div>";
        }

        $html .= "</div></div>";
        return $html;
    }
}
