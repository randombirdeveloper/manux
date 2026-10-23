<?php

declare(strict_types=1);

namespace App\Table;

use App\Core\FileLoader;
use App\Form\FormBuilder;

final class TablePaginationRenderer
{
    public function render(TableBuilder $table, int $totalItems, int $page, int $perPage): string
    {
        if (!$table->isPaginationEnabled()) {
            return '';
        }

        $totalPages = (int)ceil($totalItems / $perPage);
        if ($totalPages <= 0) {
            $totalPages = 1;
        }

        $startIndex = ($page - 1) * $perPage + 1;
        $endIndex = min($page * $perPage, $totalItems);
        if ($totalItems === 0) {
            $startIndex = 0;
            $endIndex = 0;
        }

        $showingTokens = FileLoader::capture('theme.default.admin.table_pagination', [
            'paginationPart' => 'tokens',
            'startIndex' => $startIndex,
            'endIndex' => $endIndex,
            'totalItems' => $totalItems,
        ]);
        [$fromSpan, $toSpan, $totalSpan] = array_pad(explode('|', trim($showingTokens)), 3, '');

        $showingText = __('admin.common.showing_entries', [
            'from' => $fromSpan,
            'to' => $toSpan,
            'total' => $totalSpan,
        ]);

        $perPageSelectOptions = [];
        foreach ($table->getPerPageOptions() as $opt) {
            $perPageSelectOptions[(string)$opt] = (string)$opt;
        }

        $perPageCustomSelectHtml = FormBuilder::create('#', 'GET')
            ->setWrapForm(false)
            ->select('per_page', $perPageSelectOptions, [
                'custom' => true,
                'label' => '',
                'value' => (string)$perPage,
                'class' => 'w-20 sm:w-24 data-per-page-select-field',
            ])
            ->renderFieldsOnly();

        $startPage = max(1, $page - 2);
        $endPage = min($totalPages, $page + 2);
        $pageNumbers = [];
        for ($p = $startPage; $p <= $endPage; $p++) {
            $pageNumbers[] = [
                'num' => $p,
                'activeClass' => ($p === $page) ? ' active bg-brand-600 text-white border-brand-600 shadow-md shadow-brand-600/30' : ' bg-dark-bg text-dark-muted hover:text-white hover:bg-dark-hover',
            ];
        }

        return FileLoader::capture('theme.default.admin.table_pagination', [
            'paginationPart' => 'main',
            'showingText' => $showingText,
            'perPageLabel' => sanitize(__('admin.common.per_page')),
            'perPageCustomSelectHtml' => $perPageCustomSelectHtml,
            'firstLabel' => sanitize(__('admin.common.first')),
            'prevLabel' => sanitize(__('admin.common.previous')),
            'nextLabel' => sanitize(__('admin.common.next')),
            'lastLabel' => sanitize(__('admin.common.last')),
            'firstDisabled' => ($page <= 1) ? ' opacity-40 cursor-not-allowed' : ' hover:bg-dark-hover hover:text-white',
            'prevDisabled' => ($page <= 1) ? ' opacity-40 cursor-not-allowed' : ' hover:bg-dark-hover hover:text-white',
            'nextDisabled' => ($page >= $totalPages) ? ' opacity-40 cursor-not-allowed' : ' hover:bg-dark-hover hover:text-white',
            'lastDisabled' => ($page >= $totalPages) ? ' opacity-40 cursor-not-allowed' : ' hover:bg-dark-hover hover:text-white',
            'prevPageNum' => max(1, $page - 1),
            'nextPageNum' => min($totalPages, $page + 1),
            'totalPages' => $totalPages,
            'pageNumbers' => $pageNumbers,
        ]);
    }
}
