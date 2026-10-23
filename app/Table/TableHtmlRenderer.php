<?php

declare(strict_types=1);

namespace App\Table;

use App\Core\FileLoader;

class TableHtmlRenderer
{
    private ?TableToolbarRenderer $toolbarRenderer = null;
    private ?TablePaginationRenderer $paginationRenderer = null;

    private function getToolbarRenderer(): TableToolbarRenderer
    {
        return $this->toolbarRenderer ??= new TableToolbarRenderer();
    }

    private function getPaginationRenderer(): TablePaginationRenderer
    {
        return $this->paginationRenderer ??= new TablePaginationRenderer();
    }

    public function renderStatCards(TableBuilder $table): string
    {
        if (!$table->isStatsEnabled()) {
            return '';
        }

        $cards = $table->getStatCards();
        if (empty($cards)) {
            return '';
        }

        $preparedCards = [];
        foreach ($cards as $c) {
            $preparedCards[] = [
                'title' => sanitize((string)$c['title']),
                'val' => sanitize((string)$c['value']),
                'icon' => sanitize((string)($c['icon'] ?? 'fa-chart-simple')),
                'subtitle' => !empty($c['subtitle']) ? sanitize((string)$c['subtitle']) : null,
                'colorClass' => sanitize((string)($c['color'] ?? 'brand')),
            ];
        }

        return FileLoader::capture('theme.default.admin.table_html', [
            'tablePart' => 'stats',
            'cards' => $preparedCards,
        ]);
    }

    public function renderToolbarWidgets(TableBuilder $table): string
    {
        return $this->getToolbarRenderer()->renderToolbarWidgets($table);
    }

    public function renderBulkBar(TableBuilder $table): string
    {
        return $this->getToolbarRenderer()->renderBulkBar($table);
    }

    public function renderPaginationFooter(TableBuilder $table, int $totalItems, int $page, int $perPage): string
    {
        return $this->getPaginationRenderer()->render($table, $totalItems, $page, $perPage);
    }

    public function render(TableBuilder $table): string
    {
        $rows = $table->getRows();
        $columns = $table->getColumns();

        if (empty($rows)) {
            $msg = $table->getEmptyMessage() !== '' ? $table->getEmptyMessage() : (string)__('admin.common.no_records');
            $icon = $table->getEmptyIcon() !== '' ? $table->getEmptyIcon() : 'fa-folder-open';
            $desc = $table->getEmptyDescription();

            return FileLoader::capture('theme.default.admin.table_html', [
                'tablePart' => 'empty',
                'msg' => $msg,
                'icon' => $icon,
                'desc' => $desc,
            ]);
        }

        $allRows = $rows;
        $totalItems = $table->getTotalItems() ?? count($allRows);
        $displayRows = $allRows;

        if ($table->isPaginationEnabled() && $table->getTotalItems() === null) {
            $startIndex = ($table->getCurrentPage() - 1) * $table->getPerPage();
            $displayRows = array_slice($allRows, $startIndex, $table->getPerPage());
        }

        $headerCols = [];
        foreach ($columns as $col) {
            $alignClass = $col->align === 'right' ? 'admin-table__cell--right text-right' : ($col->align === 'center' ? 'admin-table__cell--center text-center' : '');
            $columnKey = sanitize($col->key);
            $sortAttr = $col->sortable ? " data-column-key='{$columnKey}' data-sort-key='{$columnKey}' data-sort-dir='none' aria-sort='none' tabindex='0' class='admin-table__head {$alignClass} admin-table__head--sortable'" : " data-column-key='{$columnKey}' class='admin-table__head {$alignClass}'";
            $headerCols[] = [
                'label' => sanitize($col->label),
                'sortAttr' => $sortAttr,
                'sortable' => $col->sortable,
            ];
        }

        $renderedRows = [];
        foreach ($displayRows as $row) {
            $strValues = array_map(function ($v) {
                if (is_array($v) || is_object($v)) {
                    $enc = json_encode($v);
                    return is_string($enc) ? $enc : '';
                }
                return (string)$v;
            }, $row);
            $searchData = sanitize(strtolower(implode(' ', array_map('strip_tags', $strValues))));
            $rowId = sanitize((string)($row[$table->getBulkIdKey()] ?? ($row['id'] ?? '')));
            $parentId = sanitize((string)($row['parent_id'] ?? 0));
            $depth = sanitize((string)($row['depth'] ?? 0));

            $cells = [];
            $cardFields = [];
            foreach ($columns as $key => $col) {
                $alignClass = $col->align === 'right' ? 'admin-table__cell--right text-right' : ($col->align === 'center' ? 'admin-table__cell--center text-center' : '');
                $val = $row[$key] ?? '';
                $formattedVal = $col->formatValue($val, $row);
                $cells[] = [
                    'key' => sanitize((string)$key),
                    'alignClass' => $alignClass,
                    'html' => $formattedVal,
                ];
                if ($key !== 'actions') {
                    $cardFields[] = [
                        'label' => sanitize($col->label),
                        'html' => $formattedVal,
                    ];
                }
            }

            $actionsHtml = null;
            if (isset($columns['actions'])) {
                $actionsHtml = $columns['actions']->formatValue($row['actions'] ?? '', $row);
            }

            $renderedRows[] = [
                'rowId' => $rowId,
                'parentId' => $parentId,
                'depth' => $depth,
                'searchData' => $searchData,
                'cells' => $cells,
                'cardFields' => $cardFields,
                'actionsHtml' => $actionsHtml,
            ];
        }

        return FileLoader::capture('theme.default.admin.table_html', [
            'tablePart' => 'main',
            'statsHtml' => $this->renderStatCards($table),
            'bulkUrlAttr' => sanitize($table->getBulkUrl()),
            'bulkTitleAttr' => sanitize(__('admin.common.confirm_bulk_title')),
            'bulkTextAttr' => sanitize(__('admin.common.confirm_bulk_text')),
            'toolbarHtml' => $this->renderToolbarWidgets($table),
            'bulkBarHtml' => $this->renderBulkBar($table),
            'isBulkEnabled' => $table->isBulkEnabled(),
            'selectAllLabel' => sanitize(__('admin.common.select_all')),
            'selectLabel' => sanitize(__('admin.common.select')),
            'headerCols' => $headerCols,
            'renderedRows' => $renderedRows,
            'paginationHtml' => $table->isPaginationEnabled()
                ? $this->renderPaginationFooter($table, $totalItems, $table->getCurrentPage(), $table->getPerPage())
                : '',
        ]);
    }
}
