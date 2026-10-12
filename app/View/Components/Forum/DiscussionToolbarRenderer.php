<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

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
        $searchUrl = route('search.results');
        $searchPlaceholder = (string)__('theme.discussions.search_placeholder');
        $advancedToggleText = (string)__('theme.discussions.advanced_toggle');
        $filterBtnLabel = (string)__('admin.common.filter');
        $viewModeLabel = (string)__('components.category_list.view_mode');
        $viewSingleLabel = (string)__('theme.discussions.view_single');
        $viewDoubleLabel = (string)__('theme.discussions.view_double');
        $collapseLabel = (string)__('theme.sections.collapse');
        $expandLabel = (string)__('theme.sections.expand');

        $hasAdvancedFilters = $result->unanswered
            || $result->hasAttachments
            || $result->mine
            || $result->dateFrom !== null
            || $result->dateTo !== null;

        $sortSelect = "<select name='sort' class='form-select form-select--sm' aria-label='" . $this->sanitize((string)__('theme.discussions.sort_label')) . "'>";
        foreach (ThreadSortMode::cases() as $mode) {
            $sel = $result->sortMode === $mode ? " selected='selected'" : '';
            $label = (string)__($mode->labelKey());
            $sortSelect .= "<option value='{$mode->value}'{$sel}>" . $this->sanitize($label) . "</option>";
        }
        $sortSelect .= "</select>";

        $statusSelect = "<select name='status' class='form-select form-select--sm' aria-label='" . $this->sanitize((string)__('theme.discussions.status_label')) . "'>";
        $allStatusSel = $result->statusFilter === null ? " selected='selected'" : '';
        $statusSelect .= "<option value=''{$allStatusSel}>" . $this->sanitize((string)__('theme.discussions.status_all')) . "</option>";
        foreach (ThreadFilterStatus::cases() as $st) {
            $sel = $result->statusFilter === $st ? " selected='selected'" : '';
            $label = (string)__($st->labelKey());
            $statusSelect .= "<option value='{$st->value}'{$sel}>" . $this->sanitize($label) . "</option>";
        }
        $statusSelect .= "</select>";

        $prefixSelect = '';
        if (!empty($prefixes)) {
            $prefixSelect = "<select name='prefix' class='form-select form-select--sm' aria-label='" . $this->sanitize((string)__('theme.discussions.prefix_label')) . "'>";
            $allPrefixSel = ($result->prefixId === null || $result->prefixId === 0) ? " selected='selected'" : '';
            $prefixSelect .= "<option value='0'{$allPrefixSel}>" . $this->sanitize((string)__('theme.discussions.prefix_all')) . "</option>";
            foreach ($prefixes as $pref) {
                $pId = is_object($pref) ? (int)($pref->id ?? 0) : (int)($pref['id'] ?? 0);
                $pName = is_object($pref) ? (string)($pref->name ?? '') : (string)($pref['name'] ?? '');
                $pSel = $result->prefixId === $pId ? " selected='selected'" : '';
                $prefixSelect .= "<option value='{$pId}'{$pSel}>" . $this->sanitize($pName) . "</option>";
            }
            $prefixSelect .= "</select>";
        }

        $categorySelect = '';
        if ($showCategorySelect && !empty($categories)) {
            $categorySelect = "<select name='category_id' class='form-select form-select--sm' aria-label='" . $this->sanitize((string)__('theme.discussions.category_label')) . "'>";
            $allCatSel = ($result->categoryId === null || $result->categoryId === 0) ? " selected='selected'" : '';
            $categorySelect .= "<option value='0'{$allCatSel}>" . $this->sanitize((string)__('theme.discussions.category_all')) . "</option>";
            foreach ($categories as $cat) {
                $cId = is_object($cat) ? (int)($cat->id ?? 0) : (int)($cat['id'] ?? 0);
                $cName = is_object($cat) ? (string)($cat->name ?? '') : (string)($cat['name'] ?? '');
                if (function_exists('localized_value')) {
                    $cName = localized_value($cName);
                }
                $cSel = $result->categoryId === $cId ? " selected='selected'" : '';
                $categorySelect .= "<option value='{$cId}'{$cSel}>" . $this->sanitize($cName) . "</option>";
            }
            $categorySelect .= "</select>";
        }

        $hiddenInputs = "<input type='hidden' name='page' value='1' />";
        if (!$showCategorySelect && $result->categoryId !== null && $result->categoryId > 0) {
            $hiddenInputs .= "<input type='hidden' name='category_id' value='{$result->categoryId}' />";
        }

        $searchHtml = '';
        if ($showSearch) {
            $searchHtml = "<div class='threads-toolbar__search'>
                <form action='{$searchUrl}' method='GET' class='threads-search-form' role='search' novalidate>
                    <input type='search' name='q' class='form-input threads-search-input' placeholder='{$searchPlaceholder}' aria-label='{$searchPlaceholder}' />
                    <button type='submit' class='btn btn--outline threads-search-btn' aria-label='{$searchPlaceholder}'>
                        <i class='fa-solid fa-magnifying-glass'></i>
                    </button>
                </form>
            </div>";
        }

        $toggleActive = $hasAdvancedFilters ? ' threads-toolbar__filter-toggle--active' : '';
        $toggleExpanded = $hasAdvancedFilters ? 'true' : 'false';

        $collapseBtnHtml = '';
        if ($bodyId !== null && $storageKey !== null) {
            $collapseBtnHtml = "<button type='button' class='panel__collapse-btn' data-collapse-target='#{$bodyId}' aria-controls='{$bodyId}' data-collapse-storage='{$storageKey}' aria-expanded='true' aria-label='{$collapseLabel}' data-collapse-expand-label='{$expandLabel}' data-collapse-collapse-label='{$collapseLabel}'>
                <i class='fa-solid fa-chevron-up panel__collapse-icon'></i>
            </button>";
        }

        $chipsHtml = $this->renderActiveChips($baseUrl, $result, $prefixes, $categories, $showCategorySelect, $targetRegionId);

        $advancedPanelHtml = $this->renderAdvancedPanel($baseUrl, $result, $hasAdvancedFilters, $targetRegionId);

        $viewModeSwitcherHtml = "<div class='threads-view-mode-switcher' role='group' aria-label='" . $this->sanitize($viewModeLabel) . "'>
            <button type='button' class='btn btn--icon btn--sm view-mode-btn view-mode-btn--active' data-threads-view='single' aria-pressed='true' title='{$viewSingleLabel}' aria-label='{$viewSingleLabel}'>
                <i class='fa-solid fa-bars'></i>
            </button>
            <button type='button' class='btn btn--icon btn--sm view-mode-btn' data-threads-view='double' aria-pressed='false' title='{$viewDoubleLabel}' aria-label='{$viewDoubleLabel}'>
                <i class='fa-solid fa-table-columns'></i>
            </button>
        </div>";

        $actionsHtml = "<div class='threads-toolbar__actions'>
            {$viewModeSwitcherHtml}
            {$collapseBtnHtml}
        </div>";

        $topClass = 'threads-toolbar__top';
        if ($searchHtml === '' && $collapseBtnHtml === '') {
            $topClass .= ' threads-toolbar__top--switcher-only';
        }

        $topHtml = "<div class='{$topClass}'>
            {$searchHtml}
            {$actionsHtml}
        </div>";

        return "<div class='threads-toolbar-wrapper'>
            <div class='threads-toolbar'>
                {$topHtml}
                <div class='threads-toolbar__controls'>
                    <button type='button' class='btn btn--outline btn--sm threads-toolbar__filter-toggle{$toggleActive}' data-threads-filter-toggle aria-expanded='{$toggleExpanded}' aria-controls='threads-advanced-filters'>
                        <i class='fa-solid fa-sliders mr-1.5'></i><span>{$advancedToggleText}</span>
                    </button>
                    <form action='{$baseUrl}' method='GET' class='threads-toolbar__filters' data-threads-filters hx-get='{$baseUrl}' hx-target='{$targetRegionId}' hx-swap='outerHTML' hx-push-url='true' hx-sync='this:replace'>
                        {$hiddenInputs}
                        {$categorySelect}
                        {$sortSelect}
                        {$statusSelect}
                        {$prefixSelect}
                        <noscript><button type='submit' class='btn btn--sm btn--secondary'>" . $this->sanitize($filterBtnLabel) . "</button></noscript>
                    </form>
                </div>
            </div>
            {$advancedPanelHtml}
            {$chipsHtml}
        </div>";
    }

    private function renderAdvancedPanel(
        string $baseUrl,
        DiscussionQueryResult $result,
        bool $isOpen,
        string $targetRegionId
    ): string {
        $hiddenAttr = $isOpen ? '' : ' hidden';
        $openClass = $isOpen ? ' threads-advanced-panel--open' : '';

        $unansweredChecked = $result->unanswered ? " checked='checked'" : '';
        $attachmentsChecked = $result->hasAttachments ? " checked='checked'" : '';
        $mineChecked = $result->mine ? " checked='checked'" : '';
        $dateFromVal = $this->sanitize($result->dateFrom ?? '');
        $dateToVal = $this->sanitize($result->dateTo ?? '');

        $unansweredLabel = (string)__('theme.discussions.filter_unanswered');
        $attachmentsLabel = (string)__('theme.discussions.filter_has_attachments');
        $mineLabel = (string)__('theme.discussions.filter_mine');
        $dateFromLabel = (string)__('theme.discussions.date_from');
        $dateToLabel = (string)__('theme.discussions.date_to');
        $applyLabel = (string)__('theme.discussions.apply_filters');
        $clearLabel = (string)__('theme.discussions.clear_filters');

        return "<div id='threads-advanced-filters' class='threads-advanced-panel{$openClass}'{$hiddenAttr}>
            <div class='threads-advanced-panel__grid'>
                <div class='threads-advanced-panel__checkboxes'>
                    <label class='form-check'>
                        <input type='checkbox' name='unanswered' value='1' form='threads-filters-form' class='form-check-input'{$unansweredChecked} data-filter-bind='unanswered' />
                        <span class='form-check-label'>{$unansweredLabel}</span>
                    </label>
                    <label class='form-check'>
                        <input type='checkbox' name='has_attachments' value='1' form='threads-filters-form' class='form-check-input'{$attachmentsChecked} data-filter-bind='has_attachments' />
                        <span class='form-check-label'>{$attachmentsLabel}</span>
                    </label>
                    <label class='form-check'>
                        <input type='checkbox' name='mine' value='1' form='threads-filters-form' class='form-check-input'{$mineChecked} data-filter-bind='mine' />
                        <span class='form-check-label'>{$mineLabel}</span>
                    </label>
                </div>
                <div class='threads-advanced-panel__dates'>
                    <div class='form-group'>
                        <label for='filter-date-from' class='form-label text-xs'>{$dateFromLabel}</label>
                        <input type='date' id='filter-date-from' name='date_from' value='{$dateFromVal}' class='form-input form-input--sm' data-filter-bind='date_from' />
                    </div>
                    <div class='form-group'>
                        <label for='filter-date-to' class='form-label text-xs'>{$dateToLabel}</label>
                        <input type='date' id='filter-date-to' name='date_to' value='{$dateToVal}' class='form-input form-input--sm' data-filter-bind='date_to' />
                    </div>
                </div>
            </div>
            <div class='threads-advanced-panel__actions'>
                <button type='button' class='btn btn--primary btn--sm' data-threads-apply-filters>
                    <i class='fa-solid fa-check mr-1.5'></i><span>{$applyLabel}</span>
                </button>
                <a href='{$baseUrl}' class='btn btn--outline btn--sm' hx-get='{$baseUrl}' hx-target='{$targetRegionId}' hx-swap='outerHTML' hx-push-url='true'>
                    <i class='fa-solid fa-rotate-left mr-1.5'></i><span>{$clearLabel}</span>
                </a>
            </div>
        </div>";
    }

    private function renderActiveChips(
        string $baseUrl,
        DiscussionQueryResult $result,
        array $prefixes,
        array $categories,
        bool $showCategorySelect,
        string $targetRegionId
    ): string {
        $chips = [];
        $baseParams = $result->toQueryParameters($showCategorySelect);
        unset($baseParams['page']);

        if ($showCategorySelect && $result->categoryId !== null && $result->categoryId > 0) {
            $catName = (string)$result->categoryId;
            foreach ($categories as $c) {
                $cId = is_object($c) ? (int)($c->id ?? 0) : (int)($c['id'] ?? 0);
                if ($cId === $result->categoryId) {
                    $catName = is_object($c) ? (string)($c->name ?? '') : (string)($c['name'] ?? '');
                    if (function_exists('localized_value')) {
                        $catName = localized_value($catName);
                    }
                    break;
                }
            }
            $params = $baseParams;
            unset($params['category_id']);
            $removeUrl = $this->buildFilterUrl($baseUrl, $params);
            $chips[] = [
                'label' => (string)__('theme.discussions.chip_category', ['value' => $catName]),
                'remove_url' => $removeUrl,
                'filter_name' => 'category_id',
            ];
        }

        if ($result->prefixId !== null && $result->prefixId > 0) {
            $pName = (string)$result->prefixId;
            foreach ($prefixes as $p) {
                $pId = is_object($p) ? (int)($p->id ?? 0) : (int)($p['id'] ?? 0);
                if ($pId === $result->prefixId) {
                    $pName = is_object($p) ? (string)($p->name ?? '') : (string)($p['name'] ?? '');
                    break;
                }
            }
            $params = $baseParams;
            unset($params['prefix']);
            $removeUrl = $this->buildFilterUrl($baseUrl, $params);
            $chips[] = [
                'label' => (string)__('theme.discussions.chip_prefix', ['value' => $pName]),
                'remove_url' => $removeUrl,
                'filter_name' => 'prefix',
            ];
        }

        if ($result->statusFilter !== null) {
            $stLabel = (string)__($result->statusFilter->labelKey());
            $params = $baseParams;
            unset($params['status']);
            $removeUrl = $this->buildFilterUrl($baseUrl, $params);
            $chips[] = [
                'label' => (string)__('theme.discussions.chip_status', ['value' => $stLabel]),
                'remove_url' => $removeUrl,
                'filter_name' => 'status',
            ];
        }

        if ($result->sortMode !== ThreadSortMode::ACTIVITY) {
            $sLabel = (string)__($result->sortMode->labelKey());
            $params = $baseParams;
            unset($params['sort']);
            $removeUrl = $this->buildFilterUrl($baseUrl, $params);
            $chips[] = [
                'label' => (string)__('theme.discussions.chip_sort', ['value' => $sLabel]),
                'remove_url' => $removeUrl,
                'filter_name' => 'sort',
            ];
        }

        if ($result->unanswered) {
            $params = $baseParams;
            unset($params['unanswered']);
            $removeUrl = $this->buildFilterUrl($baseUrl, $params);
            $chips[] = [
                'label' => (string)__('theme.discussions.chip_unanswered'),
                'remove_url' => $removeUrl,
                'filter_name' => 'unanswered',
            ];
        }

        if ($result->hasAttachments) {
            $params = $baseParams;
            unset($params['has_attachments']);
            $removeUrl = $this->buildFilterUrl($baseUrl, $params);
            $chips[] = [
                'label' => (string)__('theme.discussions.chip_has_attachments'),
                'remove_url' => $removeUrl,
                'filter_name' => 'has_attachments',
            ];
        }

        if ($result->mine) {
            $params = $baseParams;
            unset($params['mine']);
            $removeUrl = $this->buildFilterUrl($baseUrl, $params);
            $chips[] = [
                'label' => (string)__('theme.discussions.chip_mine'),
                'remove_url' => $removeUrl,
                'filter_name' => 'mine',
            ];
        }

        if ($result->dateFrom !== null) {
            $params = $baseParams;
            unset($params['date_from']);
            $removeUrl = $this->buildFilterUrl($baseUrl, $params);
            $chips[] = [
                'label' => (string)__('theme.discussions.chip_date_from', ['value' => $result->dateFrom]),
                'remove_url' => $removeUrl,
                'filter_name' => 'date_from',
            ];
        }

        if ($result->dateTo !== null) {
            $params = $baseParams;
            unset($params['date_to']);
            $removeUrl = $this->buildFilterUrl($baseUrl, $params);
            $chips[] = [
                'label' => (string)__('theme.discussions.chip_date_to', ['value' => $result->dateTo]),
                'remove_url' => $removeUrl,
                'filter_name' => 'date_to',
            ];
        }

        if (empty($chips)) {
            return '';
        }

        $clearAllLabel = (string)__('theme.discussions.clear_filters');
        $chipsHtml = "<div class='threads-active-chips' role='region'>";
        foreach ($chips as $chip) {
            $removeAria = $this->sanitize((string)__('theme.discussions.remove_filter', ['filter' => $chip['filter_name']]));
            $chipsHtml .= "<span class='badge-chip'>
                <span>" . $this->sanitize($chip['label']) . "</span>
                <a href='{$chip['remove_url']}' class='badge-chip__remove' aria-label='{$removeAria}' hx-get='{$chip['remove_url']}' hx-target='{$targetRegionId}' hx-swap='outerHTML' hx-push-url='true'>
                    <i class='fa-solid fa-xmark'></i>
                </a>
            </span>";
        }

        $chipsHtml .= "<a href='{$baseUrl}' class='threads-active-chips__clear' hx-get='{$baseUrl}' hx-target='{$targetRegionId}' hx-swap='outerHTML' hx-push-url='true'>
            {$clearAllLabel}
        </a>";
        $chipsHtml .= "</div>";

        return $chipsHtml;
    }

    private function buildFilterUrl(string $baseUrl, array $params): string
    {
        if (empty($params)) {
            return $baseUrl;
        }

        $separator = str_contains($baseUrl, '?') ? '&' : '?';
        return $baseUrl . $separator . http_build_query($params);
    }
}
