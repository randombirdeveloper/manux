<?php

declare(strict_types=1);

namespace App\Table;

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

        $showingText = __('admin.common.showing_entries', [
            'from' => "<span data-pagination-from>{$startIndex}</span>",
            'to' => "<span data-pagination-to>{$endIndex}</span>",
            'total' => "<span data-pagination-total>{$totalItems}</span>",
        ]);

        $html = "<div class='px-4 sm:px-6 py-4 bg-dark-bg/40 border-t border-dark-border flex flex-col md:flex-row md:items-center justify-between gap-4 select-none' data-pagination-container>";
        $html .= "<div class='flex flex-wrap items-center justify-between sm:justify-start gap-3 sm:gap-4 text-xs text-dark-muted font-medium'>";
        $html .= "<div>{$showingText}</div>";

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

        $html .= "<div class='flex items-center gap-2'>";
        $html .= "<span>" . sanitize(__('admin.common.per_page')) . ":</span>";
        $html .= "<div class='w-20 sm:w-24'>{$perPageCustomSelectHtml}</div>";
        $html .= "</div>";
        $html .= "</div>";

        $html .= "<div class='flex items-center gap-1.5 flex-wrap justify-end'>";

        $firstLabel = sanitize(__('admin.common.first'));
        $prevLabel = sanitize(__('admin.common.previous'));
        $nextLabel = sanitize(__('admin.common.next'));
        $lastLabel = sanitize(__('admin.common.last'));

        $firstDisabled = ($page <= 1) ? ' opacity-40 cursor-not-allowed' : ' hover:bg-dark-hover hover:text-white';
        $prevDisabled = ($page <= 1) ? ' opacity-40 cursor-not-allowed' : ' hover:bg-dark-hover hover:text-white';
        $nextDisabled = ($page >= $totalPages) ? ' opacity-40 cursor-not-allowed' : ' hover:bg-dark-hover hover:text-white';
        $lastDisabled = ($page >= $totalPages) ? ' opacity-40 cursor-not-allowed' : ' hover:bg-dark-hover hover:text-white';

        $html .= "<button type='button' data-page-btn='1' class='px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg border border-dark-border text-dark-muted transition-all table-pagination-btn{$firstDisabled}'>{$firstLabel}</button>";
        $prevPageNum = max(1, $page - 1);
        $html .= "<button type='button' data-page-btn='{$prevPageNum}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg border border-dark-border text-dark-muted transition-all table-pagination-btn{$prevDisabled}'>{$prevLabel}</button>";

        $startPage = max(1, $page - 2);
        $endPage = min($totalPages, $page + 2);
        for ($p = $startPage; $p <= $endPage; $p++) {
            $activeClass = ($p === $page) ? ' active bg-brand-600 text-white border-brand-600 shadow-md shadow-brand-600/30' : ' bg-dark-bg text-dark-muted hover:text-white hover:bg-dark-hover';
            $html .= "<button type='button' data-page-btn='{$p}' class='px-3 py-1.5 rounded-lg text-xs font-semibold border border-dark-border transition-all table-pagination-btn{$activeClass}'>{$p}</button>";
        }

        $nextPageNum = min($totalPages, $page + 1);
        $html .= "<button type='button' data-page-btn='{$nextPageNum}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg border border-dark-border text-dark-muted transition-all table-pagination-btn{$nextDisabled}'>{$nextLabel}</button>";
        $html .= "<button type='button' data-page-btn='{$totalPages}' class='px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg border border-dark-border text-dark-muted transition-all table-pagination-btn{$lastDisabled}'>{$lastLabel}</button>";

        $html .= "</div>";
        $html .= "</div>";

        return $html;
    }
}
