<?php

declare(strict_types=1);

namespace App\Table;

use App\Form\FormBuilder;

final class TableToolbarRenderer
{
    public function renderToolbarWidgets(TableBuilder $table): string
    {
        if (!$table->showWidgets()) {
            return '';
        }

        $html = "<div class='p-3.5 sm:p-4 bg-dark-bg/40 border-b border-dark-border flex flex-col gap-3 select-none'>";
        $html .= "<div class='flex items-center gap-2.5 sm:gap-3'>";
        $html .= "<div class='flex-1 min-w-0'>";

        if ($table->isSearchWidgetEnabled()) {
            $html .= FormBuilder::create('#', 'GET')
                ->setWrapForm(false)
                ->text('table_search', [
                    'label' => '',
                    'placeholder' => __('admin.common.search'),
                    'icon' => 'fa-magnifying-glass',
                    'class' => 'w-full py-2 rounded-xl text-sm data-table-search',
                ])
                ->renderFieldsOnly();
        }
        $html .= "</div>";

        if ($table->isSortWidgetEnabled()) {
            $sortOptions = ['' => __('admin.common.sort_by')];
            foreach ($table->getColumns() as $col) {
                if ($col->sortable) {
                    $sortOptions[$col->key . '_asc'] = $col->label . ' ' . __('admin.common.asc');
                    $sortOptions[$col->key . '_desc'] = $col->label . ' ' . __('admin.common.desc');
                }
            }

            $html .= "<div class='flex-shrink-0 w-48 min-w-48'>";
            $html .= FormBuilder::create('#', 'GET')
                ->setWrapForm(false)
                ->select('table_sort', $sortOptions, [
                    'label' => '',
                    'icon' => 'fa-arrow-down-short-wide',
                    'class' => 'py-2 rounded-xl text-sm data-table-sort-select',
                ])
                ->renderFieldsOnly();
            $html .= "</div>";
        }

        $html .= "</div>";

        $hasRow2 = $table->isViewToggleEnabled() || $table->isExportEnabled();
        if ($hasRow2) {
            $html .= "<div class='flex items-center justify-between gap-2.5'>";

            if ($table->isViewToggleEnabled()) {
                $tableViewTitle = sanitize(__('admin.common.table_view'));
                $cardViewTitle = sanitize(__('admin.common.card_view'));
                $tableLabel = sanitize(__('admin.common.table'));
                $cardsLabel = sanitize(__('admin.common.cards'));

                $html .= "<div class='flex items-center bg-dark-bg border border-dark-border rounded-xl p-1 gap-1 flex-shrink-0'>";
                $html .= "<button type='button' data-table-view-toggle='table' title='{$tableViewTitle}' aria-label='{$tableViewTitle}' aria-pressed='true' class='px-3.5 py-2 rounded-lg text-xs font-semibold transition-all bg-brand-600 text-white shadow-sm flex items-center gap-1.5 cursor-pointer border-0'>";
                $html .= "<i class='fa-solid fa-table-cells-large text-xs'></i><span class='inline'>{$tableLabel}</span>";
                $html .= "</button>";
                $html .= "<button type='button' data-table-view-toggle='cards' title='{$cardViewTitle}' aria-label='{$cardViewTitle}' aria-pressed='false' class='px-3.5 py-2 rounded-lg text-xs font-semibold transition-all text-dark-muted hover:text-white hover:bg-dark-hover flex items-center gap-1.5 cursor-pointer border-0'>";
                $html .= "<i class='fa-solid fa-border-all text-xs'></i><span class='inline'>{$cardsLabel}</span>";
                $html .= "</button>";
                $html .= "</div>";
            }

            $html .= "<div class='flex items-center gap-2.5 flex-shrink-0'>";

            if ($table->isExportEnabled()) {
                $exportLabel = __('admin.common.export_formats');
                $exportCustomSelectHtml = FormBuilder::create('#', 'GET')
                    ->setWrapForm(false)
                    ->select('table_export', [
                        '' => $exportLabel,
                        'excel' => __('admin.common.export_csv'),
                        'docx' => __('admin.common.export_docx'),
                        'pdf' => __('admin.common.export_pdf'),
                        'txt' => __('admin.common.export_txt'),
                    ], [
                        'custom' => true,
                        'label' => '',
                        'icon' => 'fa-file-export',
                        'placeholder' => $exportLabel,
                        'class' => 'w-full data-table-export-select-field',
                    ])
                    ->renderFieldsOnly();

                $html .= "<div class='w-auto min-w-0 data-table-export-container'>{$exportCustomSelectHtml}</div>";
            }

            if ($table->isViewToggleEnabled()) {
                $cardColsCustomSelectHtml = FormBuilder::create('#', 'GET')
                    ->setWrapForm(false)
                    ->select('mobile_card_cols', [
                        '1' => __('admin.common.column_single'),
                        '2' => __('admin.common.column_double'),
                    ], [
                        'custom' => true,
                        'label' => '',
                        'icon' => 'fa-table-columns',
                        'value' => '1',
                        'placeholder' => __('admin.common.card_layout'),
                        'class' => 'w-full data-mobile-card-cols-field',
                    ])
                    ->renderFieldsOnly();

                $cardTitle = sanitize(__('admin.common.card_layout'));
                $html .= "<div class='w-auto min-w-0 data-card-cols-container hidden' title='{$cardTitle}'>{$cardColsCustomSelectHtml}</div>";
            }

            $html .= "</div>";
            $html .= "</div>";
        }

        $html .= "</div>";

        return $html;
    }

    public function renderBulkBar(TableBuilder $table): string
    {
        if (!$table->isBulkEnabled() || empty($table->getBulkActions())) {
            return '';
        }

        $bulkTitle = sanitize(__('admin.common.bulk_actions'));
        $applyLabel = sanitize(__('admin.common.apply_bulk'));

        $confirmActions = [];
        $bulkOptions = ['' => __('admin.common.select')];
        $bulkOptionAttributes = ['' => ['data-confirm' => 'false']];
        foreach ($table->getBulkActions() as $actKey => $act) {
            $label = is_array($act) ? ($act['label'] ?? $actKey) : (string)$act;
            $bulkOptions[$actKey] = $label;
            $requiresActionConfirmation = is_array($act) && !empty($act['confirm']);
            $bulkOptionAttributes[$actKey] = ['data-confirm' => $requiresActionConfirmation ? 'true' : 'false'];
            if ($requiresActionConfirmation) {
                $confirmActions[] = (string)$actKey;
            }
        }

        $encodedConfirms = json_encode($confirmActions);
        $confirmJson = sanitize(is_string($encodedConfirms) ? $encodedConfirms : '[]');

        $customSelectHtml = FormBuilder::create('#', 'GET')
            ->setWrapForm(false)
            ->select('bulk_action', $bulkOptions, [
                'custom' => true,
                'label' => '',
                'placeholder' => __('admin.common.select'),
                'class' => 'w-52 data-bulk-select-field',
                'option_attributes' => $bulkOptionAttributes,
            ])
            ->renderFieldsOnly();

        $requiresConfirmation = $confirmActions !== [] ? 'true' : 'false';
        $html = "<div class='table-bulk-bar p-4 border-b border-dark-border hidden flex-col sm:flex-row items-center justify-between gap-3' data-bulk-bar data-confirm='{$requiresConfirmation}' data-confirm-actions='{$confirmJson}'>";
        $html .= "<div class='flex items-center gap-3 text-xs font-bold text-white'>";
        $html .= "<i class='fa-solid fa-layer-group text-brand-500 text-sm'></i>";
        $html .= "<span>{$bulkTitle} (<span data-bulk-counter class='text-brand-400 font-extrabold'>0</span>)</span>";
        $html .= "</div>";

        $html .= "<div class='flex flex-col sm:flex-row items-center gap-2 w-full sm:w-auto'>";
        $html .= "<div class='w-full sm:w-52'>{$customSelectHtml}</div>";

        $html .= "<button type='button' data-bulk-apply class='w-full sm:w-auto justify-center bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl transition-all shadow-md shadow-brand-600/30 cursor-pointer border-0 flex items-center gap-1.5 flex-shrink-0'>";
        $html .= "<i class='fa-solid fa-play text-[10px]'></i><span>{$applyLabel}</span>";
        $html .= "</button>";
        $html .= "</div>";
        $html .= "</div>";

        return $html;
    }
}
