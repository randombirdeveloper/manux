<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Core\FileLoader;
use App\Domain\Enums\ThreadSortMode;
use App\Services\DiscussionQueryResult;
use App\Services\TextPresenter;

final class DiscussionToolbarChipRenderer
{
    public function render(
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
            $chips[] = [
                'label' => TextPresenter::safeText((string)__('theme.discussions.chip_category', ['value' => $catName])),
                'remove_url' => $this->buildFilterUrl($baseUrl, $params),
                'remove_aria' => TextPresenter::safeText((string)__('theme.discussions.remove_filter', ['filter' => 'category_id'])),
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
            $chips[] = [
                'label' => TextPresenter::safeText((string)__('theme.discussions.chip_prefix', ['value' => $pName])),
                'remove_url' => $this->buildFilterUrl($baseUrl, $params),
                'remove_aria' => TextPresenter::safeText((string)__('theme.discussions.remove_filter', ['filter' => 'prefix'])),
            ];
        }

        if ($result->statusFilter !== null) {
            $stLabel = (string)__($result->statusFilter->labelKey());
            $params = $baseParams;
            unset($params['status']);
            $chips[] = [
                'label' => TextPresenter::safeText((string)__('theme.discussions.chip_status', ['value' => $stLabel])),
                'remove_url' => $this->buildFilterUrl($baseUrl, $params),
                'remove_aria' => TextPresenter::safeText((string)__('theme.discussions.remove_filter', ['filter' => 'status'])),
            ];
        }

        if ($result->sortMode !== ThreadSortMode::ACTIVITY) {
            $sLabel = (string)__($result->sortMode->labelKey());
            $params = $baseParams;
            unset($params['sort']);
            $chips[] = [
                'label' => TextPresenter::safeText((string)__('theme.discussions.chip_sort', ['value' => $sLabel])),
                'remove_url' => $this->buildFilterUrl($baseUrl, $params),
                'remove_aria' => TextPresenter::safeText((string)__('theme.discussions.remove_filter', ['filter' => 'sort'])),
            ];
        }

        if ($result->unanswered) {
            $params = $baseParams;
            unset($params['unanswered']);
            $chips[] = [
                'label' => TextPresenter::safeText((string)__('theme.discussions.chip_unanswered')),
                'remove_url' => $this->buildFilterUrl($baseUrl, $params),
                'remove_aria' => TextPresenter::safeText((string)__('theme.discussions.remove_filter', ['filter' => 'unanswered'])),
            ];
        }

        if ($result->hasAttachments) {
            $params = $baseParams;
            unset($params['has_attachments']);
            $chips[] = [
                'label' => TextPresenter::safeText((string)__('theme.discussions.chip_has_attachments')),
                'remove_url' => $this->buildFilterUrl($baseUrl, $params),
                'remove_aria' => TextPresenter::safeText((string)__('theme.discussions.remove_filter', ['filter' => 'has_attachments'])),
            ];
        }

        if ($result->mine) {
            $params = $baseParams;
            unset($params['mine']);
            $chips[] = [
                'label' => TextPresenter::safeText((string)__('theme.discussions.chip_mine')),
                'remove_url' => $this->buildFilterUrl($baseUrl, $params),
                'remove_aria' => TextPresenter::safeText((string)__('theme.discussions.remove_filter', ['filter' => 'mine'])),
            ];
        }

        if ($result->dateFrom !== null) {
            $params = $baseParams;
            unset($params['date_from']);
            $chips[] = [
                'label' => TextPresenter::safeText((string)__('theme.discussions.chip_date_from', ['value' => $result->dateFrom])),
                'remove_url' => $this->buildFilterUrl($baseUrl, $params),
                'remove_aria' => TextPresenter::safeText((string)__('theme.discussions.remove_filter', ['filter' => 'date_from'])),
            ];
        }

        if ($result->dateTo !== null) {
            $params = $baseParams;
            unset($params['date_to']);
            $chips[] = [
                'label' => TextPresenter::safeText((string)__('theme.discussions.chip_date_to', ['value' => $result->dateTo])),
                'remove_url' => $this->buildFilterUrl($baseUrl, $params),
                'remove_aria' => TextPresenter::safeText((string)__('theme.discussions.remove_filter', ['filter' => 'date_to'])),
            ];
        }

        if (empty($chips)) {
            return '';
        }

        return FileLoader::capture('theme.default.block.forum.discussion_chips', [
            'chips' => $chips,
            'baseUrl' => $baseUrl,
            'targetRegionId' => $targetRegionId,
            'clearAllLabel' => (string)__('theme.discussions.clear_filters'),
        ]);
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
