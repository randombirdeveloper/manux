<?php

declare(strict_types=1);

namespace App\Table;

use App\Core\FileLoader;
use App\Form\FormBuilder;

final class TableToolbarRenderer
{
    public function renderToolbarWidgets(TableBuilder $table): string
    {
        if (!$table->showWidgets()) {
            return '';
        }

        $searchHtml = '';
        if ($table->isSearchWidgetEnabled()) {
            $searchHtml = FormBuilder::create('#', 'GET')
                ->setWrapForm(false)
                ->text('table_search', [
                    'label' => '',
                    'placeholder' => __('admin.common.search'),
                    'icon' => 'fa-magnifying-glass',
                    'class' => 'w-full py-2 rounded-xl text-sm data-table-search',
                ])
                ->renderFieldsOnly();
        }

        $sortHtml = '';
        if ($table->isSortWidgetEnabled()) {
            $sortOptions = ['' => __('admin.common.sort_by')];
            foreach ($table->getColumns() as $col) {
                if ($col->sortable) {
                    $sortOptions[$col->key . '_asc'] = $col->label . ' ' . __('admin.common.asc');
                    $sortOptions[$col->key . '_desc'] = $col->label . ' ' . __('admin.common.desc');
                }
            }

            $sortHtml = FormBuilder::create('#', 'GET')
                ->setWrapForm(false)
                ->select('table_sort', $sortOptions, [
                    'label' => '',
                    'icon' => 'fa-arrow-down-short-wide',
                    'class' => 'py-2 rounded-xl text-sm data-table-sort-select',
                ])
                ->renderFieldsOnly();
        }

        $hasRow2 = $table->isViewToggleEnabled() || $table->isExportEnabled();
        $exportCustomSelectHtml = '';
        $cardColsCustomSelectHtml = '';

        if ($hasRow2) {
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
            }
        }

        return FileLoader::capture('theme.default.admin.table_toolbar', [
            'toolbarMode' => 'widgets',
            'searchHtml' => $searchHtml,
            'sortHtml' => $sortHtml,
            'hasRow2' => $hasRow2,
            'isViewToggleEnabled' => $table->isViewToggleEnabled(),
            'tableViewTitle' => sanitize(__('admin.common.table_view')),
            'cardViewTitle' => sanitize(__('admin.common.card_view')),
            'tableLabel' => sanitize(__('admin.common.table')),
            'cardsLabel' => sanitize(__('admin.common.cards')),
            'exportCustomSelectHtml' => $exportCustomSelectHtml,
            'cardColsCustomSelectHtml' => $cardColsCustomSelectHtml,
            'cardTitle' => sanitize(__('admin.common.card_layout')),
        ]);
    }

    public function renderBulkBar(TableBuilder $table): string
    {
        if (!$table->isBulkEnabled() || empty($table->getBulkActions())) {
            return '';
        }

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

        return FileLoader::capture('theme.default.admin.table_toolbar', [
            'toolbarMode' => 'bulk',
            'requiresConfirmation' => $confirmActions !== [] ? 'true' : 'false',
            'confirmJson' => $confirmJson,
            'bulkTitle' => sanitize(__('admin.common.bulk_actions')),
            'applyLabel' => sanitize(__('admin.common.apply_bulk')),
            'customSelectHtml' => $customSelectHtml,
        ]);
    }
}
