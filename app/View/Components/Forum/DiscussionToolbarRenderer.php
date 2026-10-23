<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Core\FileLoader;
use App\Domain\Enums\ThreadFilterStatus;
use App\Domain\Enums\ThreadSortMode;
use App\Services\DiscussionQueryResult;
use App\Services\TextPresenter;

class DiscussionToolbarRenderer
{
    protected function sanitize(string $value): string
    {
        return TextPresenter::safeText($value);
    }

    public function render(
        string $baseUrl,
        DiscussionQueryResult $result,
        array $prefixes = [],
        array $categories = [],
        bool $showCategorySelect = true,
        bool $showSearch = true,
        string $targetRegionId = '#thread-list-region',
        string $widgetId = 'discussions',
        ?string $bodyId = null,
        ?string $storageKey = null
    ): string {
        $hasAdvancedFilters = $result->unanswered
            || $result->hasAttachments
            || $result->mine
            || $result->dateFrom !== null
            || $result->dateTo !== null;

        $sortOptions = [];
        foreach (ThreadSortMode::cases() as $mode) {
            $sortOptions[] = [
                'val' => $mode->value,
                'selected' => $result->sortMode === $mode,
                'label' => $this->sanitize((string)__($mode->labelKey())),
            ];
        }

        $statusOptions = [
            [
                'val' => '',
                'selected' => $result->statusFilter === null,
                'label' => $this->sanitize((string)__('theme.discussions.status_all')),
            ],
        ];
        foreach (ThreadFilterStatus::cases() as $st) {
            $statusOptions[] = [
                'val' => $st->value,
                'selected' => $result->statusFilter === $st,
                'label' => $this->sanitize((string)__($st->labelKey())),
            ];
        }

        $prefixOptions = [];
        if (!empty($prefixes)) {
            $prefixOptions[] = [
                'val' => '0',
                'selected' => ($result->prefixId === null || $result->prefixId === 0),
                'label' => $this->sanitize((string)__('theme.discussions.prefix_all')),
            ];
            foreach ($prefixes as $pref) {
                $pId = is_object($pref) ? (int)($pref->id ?? 0) : (int)($pref['id'] ?? 0);
                $pName = is_object($pref) ? (string)($pref->name ?? '') : (string)($pref['name'] ?? '');
                $prefixOptions[] = [
                    'val' => (string)$pId,
                    'selected' => $result->prefixId === $pId,
                    'label' => $this->sanitize($pName),
                ];
            }
        }

        $categoryOptions = [];
        if ($showCategorySelect && !empty($categories)) {
            $categoryOptions[] = [
                'val' => '0',
                'selected' => ($result->categoryId === null || $result->categoryId === 0),
                'label' => $this->sanitize((string)__('theme.discussions.category_all')),
            ];
            foreach ($categories as $cat) {
                $cId = is_object($cat) ? (int)($cat->id ?? 0) : (int)($cat['id'] ?? 0);
                $cName = is_object($cat) ? (string)($cat->name ?? '') : (string)($cat['name'] ?? '');
                if (function_exists('localized_value')) {
                    $cName = localized_value($cName);
                }
                $categoryOptions[] = [
                    'val' => (string)$cId,
                    'selected' => $result->categoryId === $cId,
                    'label' => $this->sanitize($cName),
                ];
            }
        }

        $hiddenCategoryId = (!$showCategorySelect && $result->categoryId !== null && $result->categoryId > 0)
            ? $result->categoryId
            : null;

        $showCollapseBtn = ($bodyId !== null && $storageKey !== null);
        $topClass = 'threads-toolbar__top' . ((!$showSearch && !$showCollapseBtn) ? ' threads-toolbar__top--switcher-only' : '');

        $chipsHtml = (new DiscussionToolbarChipRenderer())->render(
            $baseUrl,
            $result,
            $prefixes,
            $categories,
            $showCategorySelect,
            $targetRegionId
        );

        return FileLoader::capture('theme.default.block.forum.discussion_toolbar', [
            'topClass' => $topClass,
            'showSearch' => $showSearch,
            'searchUrl' => route('search.results'),
            'searchPlaceholder' => (string)__('theme.discussions.search_placeholder'),
            'viewModeLabel' => $this->sanitize((string)__('components.category_list.view_mode')),
            'viewSingleLabel' => (string)__('theme.discussions.view_single'),
            'viewDoubleLabel' => (string)__('theme.discussions.view_double'),
            'showCollapseBtn' => $showCollapseBtn,
            'bodyId' => $bodyId ?? '',
            'storageKey' => $storageKey ?? '',
            'collapseLabel' => (string)__('theme.sections.collapse'),
            'expandLabel' => (string)__('theme.sections.expand'),
            'toggleActive' => $hasAdvancedFilters ? ' threads-toolbar__filter-toggle--active' : '',
            'toggleExpanded' => $hasAdvancedFilters ? 'true' : 'false',
            'advancedToggleText' => (string)__('theme.discussions.advanced_toggle'),
            'baseUrl' => $baseUrl,
            'targetRegionId' => $targetRegionId,
            'hiddenCategoryId' => $hiddenCategoryId,
            'categoryOptions' => $categoryOptions,
            'categoryLabel' => $this->sanitize((string)__('theme.discussions.category_label')),
            'sortOptions' => $sortOptions,
            'sortLabel' => $this->sanitize((string)__('theme.discussions.sort_label')),
            'statusOptions' => $statusOptions,
            'statusLabel' => $this->sanitize((string)__('theme.discussions.status_label')),
            'prefixOptions' => $prefixOptions,
            'prefixLabel' => $this->sanitize((string)__('theme.discussions.prefix_label')),
            'filterBtnLabel' => $this->sanitize((string)__('admin.common.filter')),
            'openClass' => $hasAdvancedFilters ? ' threads-advanced-panel--open' : '',
            'hiddenAttr' => $hasAdvancedFilters ? '' : ' hidden',
            'unansweredChecked' => $result->unanswered ? " checked='checked'" : '',
            'attachmentsChecked' => $result->hasAttachments ? " checked='checked'" : '',
            'mineChecked' => $result->mine ? " checked='checked'" : '',
            'isAuthenticated' => (function_exists('current_user_id') ? (current_user_id() ?? 0) : 0) > 0,
            'dateFromVal' => $this->sanitize($result->dateFrom ?? ''),
            'dateToVal' => $this->sanitize($result->dateTo ?? ''),
            'unansweredLabel' => (string)__('theme.discussions.filter_unanswered'),
            'attachmentsLabel' => (string)__('theme.discussions.filter_has_attachments'),
            'mineLabel' => (string)__('theme.discussions.filter_mine'),
            'dateFromLabel' => (string)__('theme.discussions.date_from'),
            'dateToLabel' => (string)__('theme.discussions.date_to'),
            'applyLabel' => (string)__('theme.discussions.apply_filters'),
            'clearLabel' => (string)__('theme.discussions.clear_filters'),
            'chipsHtml' => $chipsHtml,
        ]);
    }
}
