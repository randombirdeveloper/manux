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

        $html = "<div class='admin-table-toolbar'>";
        $html .= "<div class='admin-table-toolbar__primary'>";
        $html .= "<div class='admin-table-toolbar__search'>";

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

            $html .= "<div class='admin-table-toolbar__sort'>";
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
            $html .= "<div class='admin-table-toolbar__secondary'>";

            if ($table->isViewToggleEnabled()) {
                $tableViewTitle = sanitize(__('admin.common.table_view'));
                $cardViewTitle = sanitize(__('admin.common.card_view'));
                $tableLabel = sanitize(__('admin.common.table'));
                $cardsLabel = sanitize(__('admin.common.cards'));

                $html .= "<div class='admin-table-view-switch'>";
                $html .= "<button type='button' data-table-view-toggle='table' title='{$tableViewTitle}' aria-label='{$tableViewTitle}' aria-pressed='true' class='admin-table-view-btn admin-table-view-btn--active'>";
                $html .= "<i class='fa-solid fa-table-cells-large text-xs'></i><span>{$tableLabel}</span>";
                $html .= "</button>";
                $html .= "<button type='button' data-table-view-toggle='cards' title='{$cardViewTitle}' aria-label='{$cardViewTitle}' aria-pressed='false' class='admin-table-view-btn'>";
                $html .= "<i class='fa-solid fa-border-all text-xs'></i><span>{$cardsLabel}</span>";
                $html .= "</button>";
                $html .= "</div>";
            }

            $html .= "<div class='admin-table-toolbar__actions'>";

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

                $html .= "<div class='data-table-export-container'>{$exportCustomSelectHtml}</div>";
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
                $html .= "<div class='data-card-cols-container hidden' title='{$cardTitle}'>{$cardColsCustomSelectHtml}</div>";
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
        $html = "<div class='admin-table-bulk-bar table-bulk-bar hidden' data-bulk-bar data-confirm='{$requiresConfirmation}' data-confirm-actions='{$confirmJson}'>";
        $html .= "<div class='admin-table-bulk-bar__info'>";
        $html .= "<i class='fa-solid fa-layer-group'></i>";
        $html .= "<span>{$bulkTitle} (<span data-bulk-counter class='admin-table-bulk-bar__counter'>0</span>)</span>";
        $html .= "</div>";

        $html .= "<div class='admin-table-bulk-bar__actions'>";
        $html .= "<div class='admin-table-bulk-bar__select'>{$customSelectHtml}</div>";

        $html .= "<button type='button' data-bulk-apply class='admin-table-bulk-bar__apply-btn'>";
        $html .= "<i class='fa-solid fa-play'></i><span>{$applyLabel}</span>";
        $html .= "</button>";
        $html .= "</div>";
        $html .= "</div>";

        return $html;
    }
}
