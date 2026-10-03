<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Components;

use App\Core\Container;
use App\Plugins\BlogPlugin\Domain\Enums\BlogSearchScope;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogCategoryRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogTagRepositoryInterface;
use App\View\Components\AbstractComponent;

final class BlogSearchComponent extends AbstractComponent
{
    private ?BlogCategoryRepositoryInterface $categoryRepo;
    private ?BlogTagRepositoryInterface $tagRepo;

    public function __construct(
        ?BlogCategoryRepositoryInterface $categoryRepo = null,
        ?BlogTagRepositoryInterface $tagRepo = null
    ) {
        $this->categoryRepo = $categoryRepo;
        $this->tagRepo = $tagRepo;
    }

    public function getName(): string
    {
        return 'blog_search';
    }

    public function getCategory(): string
    {
        return 'blog';
    }

    public function getIcon(): string
    {
        return 'magnifying-glass';
    }

    public function getDefaultProps(): array
    {
        return [
            'placeholder' => '',
            'show_toggle' => true,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'placeholder' => 'text',
            'show_toggle' => 'boolean',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $merged = $this->mergeProps($props);
        $search = (string)($slots['search'] ?? '');
        $scope = (string)($slots['scope'] ?? 'general');
        $sort = (string)($slots['sort'] ?? 'newest');
        $authorId = $slots['authorId'] ?? null;
        $categoryId = $slots['categoryId'] ?? null;
        $tagId = $slots['tagId'] ?? null;
        $dateFrom = (string)($slots['dateFrom'] ?? '');
        $dateTo = (string)($slots['dateTo'] ?? '');
        $hasActiveFilters = !empty($slots['hasActiveFilters']);
        $categories = $slots['categories'] ?? $this->resolveCategories();
        $tags = $slots['tags'] ?? $this->resolveTags();

        $actionUrl = (string)($slots['actionUrl'] ?? route('blog.index'));
        $placeholder = !empty($merged['placeholder'])
            ? (string)$merged['placeholder']
            : (string)__('blog.common.search_placeholder');

        $out = '<form id="blog-filter-form" action="' . $this->sanitize($actionUrl) . '" method="GET" class="blog-filter-form" role="search">';

        if ($authorId !== null && (int)$authorId > 0) {
            $out .= '<input type="hidden" name="author" value="' . (int)$authorId . '" />';
        }

        $out .= '<div class="blog-filter-form__search-wrap">'
            . '<div class="blog-filter-form__input-group">'
            . '<div class="blog-filter-form__search-box">'
            . '<i class="fa-solid fa-magnifying-glass blog-filter-form__search-icon" aria-hidden="true"></i>'
            . '<input type="search" name="q" value="' . $this->sanitize($search) . '" placeholder="' . $this->sanitize($placeholder) . '" class="blog-filter-form__search-input" autocomplete="off" />'
            . '</div>';

        if (!empty($merged['show_toggle'])) {
            $activeClass = $hasActiveFilters ? ' is-active' : '';
            $ariaExp = $hasActiveFilters ? 'true' : 'false';
            $dotHtml = $hasActiveFilters ? '<span class="blog-filter-toggle-btn__dot" aria-hidden="true"></span>' : '';

            $out .= '<button type="button" class="blog-filter-toggle-btn' . $activeClass . '" id="blog-filter-toggle" aria-expanded="' . $ariaExp . '" aria-controls="blog-filter-fields-panel" aria-label="' . $this->sanitize((string)__('blog.common.toggle_filters')) . '">'
                . '<i class="fa-solid fa-filter" aria-hidden="true"></i>'
                . '<span class="blog-filter-toggle-btn__text">' . $this->sanitize((string)__('blog.common.filters')) . '</span>'
                . $dotHtml
                . '<i class="fa-solid fa-chevron-down blog-filter-toggle-btn__chevron" aria-hidden="true"></i>'
                . '</button>';
        }

        $out .= '<button type="submit" class="blog-filter-search-submit" aria-label="' . $this->sanitize((string)__('blog.common.search_button')) . '">'
            . '<i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>'
            . '</button>'
            . '</div>'
            . '</div>';

        $fieldsClass = $hasActiveFilters ? ' is-expanded' : '';
        $out .= '<div class="blog-filter-form__fields' . $fieldsClass . '" id="blog-filter-fields-panel">'
            . '<div class="blog-filter-field blog-filter-field--scope">'
            . '<label for="filter-scope" class="blog-filter-label">'
            . '<i class="fa-solid fa-sliders" aria-hidden="true"></i>'
            . '<span>' . $this->sanitize((string)__('blog.search.scope')) . '</span>'
            . '</label>'
            . '<select name="scope" id="filter-scope" class="form-select form-select--sm">';

        foreach (BlogSearchScope::cases() as $scopeCase) {
            $selected = $scope === $scopeCase->value ? ' selected' : '';
            $out .= '<option value="' . $this->sanitize($scopeCase->value) . '"' . $selected . '>' . $this->sanitize($scopeCase->label()) . '</option>';
        }

        $out .= '</select>'
            . '</div>'
            . '<div class="blog-filter-field blog-filter-field--sort">'
            . '<label for="filter-sort" class="blog-filter-label">'
            . '<i class="fa-solid fa-arrow-down-wide-short" aria-hidden="true"></i>'
            . '<span>' . $this->sanitize((string)__('blog.common.sort')) . '</span>'
            . '</label>'
            . '<select name="sort" id="filter-sort" class="form-select form-select--sm">'
            . '<option value="newest"' . (in_array($sort, ['newest', 'date'], true) ? ' selected' : '') . '>' . $this->sanitize((string)__('blog.common.sort_latest')) . '</option>'
            . '<option value="oldest"' . ($sort === 'oldest' ? ' selected' : '') . '>' . $this->sanitize((string)__('blog.common.sort_oldest')) . '</option>'
            . '<option value="views"' . ($sort === 'views' ? ' selected' : '') . '>' . $this->sanitize((string)__('blog.common.sort_popular')) . '</option>'
            . '<option value="title_asc"' . ($sort === 'title_asc' ? ' selected' : '') . '>' . $this->sanitize((string)__('blog.common.sort_title_asc')) . '</option>'
            . '</select>'
            . '</div>'
            . '<div class="blog-filter-field blog-filter-field--category">'
            . '<label for="filter-category" class="blog-filter-label">'
            . '<i class="fa-solid fa-folder" aria-hidden="true"></i>'
            . '<span>' . $this->sanitize((string)__('blog.common.filter_category')) . '</span>'
            . '</label>'
            . '<select name="category" id="filter-category" class="form-select form-select--sm">'
            . '<option value="">' . $this->sanitize((string)__('blog.common.all_categories')) . '</option>';

        foreach ($categories as $cat) {
            $catId = (int)$cat->getId();
            $isSelected = ($categoryId !== null && (int)$categoryId === $catId) ? ' selected' : '';
            $out .= '<option value="' . $catId . '"' . $isSelected . '>' . $this->sanitize($cat->getName()) . '</option>';
        }

        $out .= '</select>'
            . '</div>'
            . '<div class="blog-filter-field blog-filter-field--tag">'
            . '<label for="filter-tag" class="blog-filter-label">'
            . '<i class="fa-solid fa-hashtag" aria-hidden="true"></i>'
            . '<span>' . $this->sanitize((string)__('blog.common.filter_tag')) . '</span>'
            . '</label>'
            . '<select name="tag" id="filter-tag" class="form-select form-select--sm">'
            . '<option value="">' . $this->sanitize((string)__('blog.common.all_tags')) . '</option>';

        foreach ($tags as $tg) {
            $tgId = (int)$tg->getId();
            $isSelected = ($tagId !== null && (int)$tagId === $tgId) ? ' selected' : '';
            $out .= '<option value="' . $tgId . '"' . $isSelected . '>#' . $this->sanitize($tg->getName()) . '</option>';
        }

        $out .= '</select>'
            . '</div>'
            . '<div class="blog-filter-field blog-filter-field--date-range">'
            . '<span class="blog-filter-label">'
            . '<i class="fa-regular fa-calendar" aria-hidden="true"></i>'
            . '<span>' . $this->sanitize((string)__('blog.common.date_range')) . '</span>'
            . '</span>'
            . '<div class="blog-filter-date-inputs">'
            . '<input type="date" name="date_from" id="filter-date-from" value="' . $this->sanitize($dateFrom) . '" class="form-input form-input--sm blog-filter-date-input" aria-label="' . $this->sanitize((string)__('blog.common.filter_date_from')) . '" />'
            . '<span class="blog-filter-date-separator" aria-hidden="true">&ndash;</span>'
            . '<input type="date" name="date_to" id="filter-date-to" value="' . $this->sanitize($dateTo) . '" class="form-input form-input--sm blog-filter-date-input" aria-label="' . $this->sanitize((string)__('blog.common.filter_date_to')) . '" />'
            . '</div>'
            . '</div>'
            . '<div class="blog-filter-actions">'
            . '<button type="submit" class="btn btn--primary btn--sm blog-filter-apply-btn">'
            . '<i class="fa-solid fa-check" aria-hidden="true"></i>'
            . '<span>' . $this->sanitize((string)__('blog.common.apply_filters')) . '</span>'
            . '</button>';

        if ($hasActiveFilters) {
            $out .= '<a href="' . $this->sanitize($actionUrl) . '" class="btn btn--ghost btn--sm blog-filter-clear-btn">'
                . '<i class="fa-solid fa-rotate-left" aria-hidden="true"></i>'
                . '<span>' . $this->sanitize((string)__('blog.common.clear')) . '</span>'
                . '</a>';
        }

        $out .= '</div></div></form>';

        return $out;
    }

    private function resolveCategories(): array
    {
        if ($this->categoryRepo !== null) {
            return $this->categoryRepo->all();
        }
        $container = Container::getInstance();
        if ($container->has(BlogCategoryRepositoryInterface::class)) {
            return $container->get(BlogCategoryRepositoryInterface::class)->all();
        }
        return [];
    }

    private function resolveTags(): array
    {
        if ($this->tagRepo !== null) {
            return $this->tagRepo->all();
        }
        $container = Container::getInstance();
        if ($container->has(BlogTagRepositoryInterface::class)) {
            return $container->get(BlogTagRepositoryInterface::class)->all();
        }
        return [];
    }
}
