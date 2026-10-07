<?php

declare(strict_types=1);

namespace App\Table;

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

        $html = "<div class='admin-stat-grid' data-table-stats-container>";
        foreach ($cards as $c) {
            $title = sanitize((string)$c['title']);
            $val = sanitize((string)$c['value']);
            $icon = sanitize((string)($c['icon'] ?? 'fa-chart-simple'));
            $subtitle = !empty($c['subtitle']) ? sanitize((string)$c['subtitle']) : null;

            $color = $c['color'] ?? 'brand';
            $colorClass = sanitize((string)$color);
            $html .= "<div class='admin-stat-card admin-stat-card--{$colorClass}'>";
            $html .= "<div class='admin-stat-card__body'>";
            $html .= "<span class='admin-stat-card__title'>{$title}</span>";
            $html .= "<div class='admin-stat-card__value'>{$val}</div>";
            if ($subtitle !== null) {
                $html .= "<span class='admin-stat-card__subtitle'>{$subtitle}</span>";
            }
            $html .= "</div>";
            $html .= "<div class='admin-stat-card__icon'>";
            $html .= "<i class='fa-solid {$icon}'></i>";
            $html .= "</div>";
            $html .= "</div>";
        }
        $html .= "</div>";

        return $html;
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
        $assetLinks = '';
        $rows = $table->getRows();
        $columns = $table->getColumns();

        if (empty($rows)) {
            $msg = $table->getEmptyMessage() !== '' ? $table->getEmptyMessage() : (string)__('admin.common.no_records');
            $icon = $table->getEmptyIcon() !== '' ? $table->getEmptyIcon() : 'fa-folder-open';
            $desc = $table->getEmptyDescription();

            $html = $assetLinks . "<div class='admin-empty-state'>";
            $html .= "<div class='admin-empty-state__icon'><i class='fa-solid " . sanitize($icon) . "'></i></div>";
            $html .= "<div class='admin-empty-state__text'>" . sanitize($msg) . "</div>";
            if ($desc !== '') {
                $html .= "<div class='admin-empty-state__subtext text-xs text-dark-muted mt-1 max-w-sm'>" . sanitize($desc) . "</div>";
            }
            $html .= "</div>";
            return $html;
        }

        $allRows = $rows;
        $totalItems = $table->getTotalItems() ?? count($allRows);
        $displayRows = $allRows;

        if ($table->isPaginationEnabled() && $table->getTotalItems() === null) {
            $startIndex = ($table->getCurrentPage() - 1) * $table->getPerPage();
            $displayRows = array_slice($allRows, $startIndex, $table->getPerPage());
        }

        $bulkUrlAttr = sanitize($table->getBulkUrl());
        $bulkTitleAttr = sanitize(__('admin.common.confirm_bulk_title'));
        $bulkTextAttr = sanitize(__('admin.common.confirm_bulk_text'));

        $html = $assetLinks;
        $html .= $this->renderStatCards($table);
        $html .= "<div class='admin-table-panel data-table-container' data-table-container data-table-view-mode='table' data-bulk-url='{$bulkUrlAttr}' data-msg-bulk-title='{$bulkTitleAttr}' data-msg-bulk-text='{$bulkTextAttr}'>";

        $html .= $this->renderToolbarWidgets($table);
        $html .= $this->renderBulkBar($table);

        $html .= "<div class='admin-table__scroll' data-table-view='table'>";
        $html .= "<table class='admin-table'>";
        $html .= "<thead><tr>";

        if ($table->isBulkEnabled()) {
            $html .= "<th scope='col' class='admin-table__select-cell'>";
            $selectAllLabel = sanitize(__('admin.common.select_all'));
            $html .= "<input type='checkbox' class='table-checkbox' data-bulk-master aria-label='{$selectAllLabel}'>";
            $html .= "</th>";
        }

        foreach ($columns as $col) {
            $alignClass = $col->align === 'right' ? 'admin-table__cell--right text-right' : ($col->align === 'center' ? 'admin-table__cell--center text-center' : '');
            $columnKey = sanitize($col->key);
            $sortAttr = $col->sortable ? " data-column-key='{$columnKey}' data-sort-key='{$columnKey}' data-sort-dir='none' aria-sort='none' tabindex='0' class='admin-table__head {$alignClass} admin-table__head--sortable'" : " data-column-key='{$columnKey}' class='admin-table__head {$alignClass}'";
            $sortIcon = $col->sortable ? " <i class='sort-icon fa-solid fa-sort'></i>" : "";
            $html .= "<th scope='col'{$sortAttr}>" . sanitize($col->label) . "{$sortIcon}</th>";
        }
        $html .= "</tr></thead>";
        $html .= "<tbody data-table-body='table'>";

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
            $html .= "<tr class='admin-table__row' data-table-row data-cat-id='{$rowId}' data-parent-id='{$parentId}' data-depth='{$depth}' data-search-text='{$searchData}'>";

            if ($table->isBulkEnabled()) {
                $html .= "<td class='admin-table__select-cell'>";
                $selectLabel = sanitize(__('admin.common.select'));
                $html .= "<input type='checkbox' class='table-checkbox' data-bulk-row value='{$rowId}' aria-label='{$selectLabel}'>";
                $html .= "</td>";
            }

            foreach ($columns as $key => $col) {
                $alignClass = $col->align === 'right' ? 'admin-table__cell--right text-right' : ($col->align === 'center' ? 'admin-table__cell--center text-center' : '');
                $val = $row[$key] ?? '';
                $formattedVal = $col->formatValue($val, $row);
                $columnKey = sanitize((string)$key);
                $html .= "<td data-column-key='{$columnKey}' class='admin-table__cell {$alignClass}'>{$formattedVal}</td>";
            }
            $html .= "</tr>";
        }
        $html .= "</tbody></table></div>";

        $html .= "<div class='admin-table__cards hidden' data-table-view='cards' data-table-body='cards'>";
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

            $html .= "<div class='admin-table-card' data-table-card data-cat-id='{$rowId}' data-sort-id='{$rowId}' data-parent-id='{$parentId}' data-depth='{$depth}' data-search-text='{$searchData}'>";
            $html .= "<div class='admin-table-card__content'>";

            if ($table->isBulkEnabled()) {
                $html .= "<div class='admin-table-card__selection'>";
                $html .= "<span>" . sanitize(__('admin.common.select')) . "</span>";
                $selectLabel = sanitize(__('admin.common.select'));
                $html .= "<input type='checkbox' class='table-checkbox' data-bulk-row value='{$rowId}' aria-label='{$selectLabel}'>";
                $html .= "</div>";
            }

            foreach ($columns as $key => $col) {
                if ($key === 'actions') {
                    continue;
                }
                $label = sanitize($col->label);
                $val = $row[$key] ?? '';
                $formattedVal = $col->formatValue($val, $row);
                $html .= "<div class='admin-table-card__field'>
                    <span class='admin-table-card__label'>{$label}</span>
                    <div class='admin-table-card__value'>{$formattedVal}</div>
                </div>";
            }
            $html .= "</div>";

            if (isset($columns['actions'])) {
                $val = $row['actions'] ?? '';
                $col = $columns['actions'];
                $formattedVal = $col->formatValue($val, $row);
                $html .= "<div class='admin-table-card__actions'>{$formattedVal}</div>";
            }
            $html .= "</div>";
        }
        $html .= "</div>";

        if ($table->isPaginationEnabled()) {
            $html .= $this->renderPaginationFooter($table, $totalItems, $table->getCurrentPage(), $table->getPerPage());
        }

        $html .= "</div>";
        return $html;
    }
}
