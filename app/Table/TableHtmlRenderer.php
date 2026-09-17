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
            $totalCount = $table->getTotalItems() ?? count($table->getRows());
            $activeCount = 0;
            foreach ($table->getRows() as $r) {
                if (!empty($r['is_active']) || !empty($r['status']) || !empty($r['active']) || !empty($r['is_default'])) {
                    $activeCount++;
                }
            }
            if ($activeCount === 0 && $totalCount > 0) {
                $activeCount = $totalCount;
            }

            $cards = [
                [
                    'title' => __('admin.common.total_records'),
                    'value' => $totalCount,
                    'icon' => 'fa-database',
                    'color' => 'brand',
                    'subtitle' => __('admin.common.database_records'),
                ],
                [
                    'title' => __('admin.common.active_records'),
                    'value' => $activeCount,
                    'icon' => 'fa-circle-check',
                    'color' => 'emerald',
                    'subtitle' => __('admin.common.processable_records'),
                ],
                [
                    'title' => __('admin.common.visible_records'),
                    'value' => count($table->getRows()),
                    'icon' => 'fa-list-check',
                    'color' => 'amber',
                    'subtitle' => __('admin.common.active_page'),
                ],
                [
                    'title' => __('admin.common.export_formats'),
                    'value' => __('admin.common.four_formats'),
                    'icon' => 'fa-file-export',
                    'color' => 'purple',
                    'subtitle' => __('admin.common.export_formats_help'),
                ],
            ];
        }

        $html = "<div class='grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6 select-none' data-table-stats-container>";
        foreach ($cards as $c) {
            $title = sanitize((string)$c['title']);
            $val = sanitize((string)$c['value']);
            $icon = sanitize((string)($c['icon'] ?? 'fa-chart-simple'));
            $subtitle = !empty($c['subtitle']) ? sanitize((string)$c['subtitle']) : null;

            $color = $c['color'] ?? 'brand';
            $iconBgClass = match($color) {
                'emerald' => 'bg-emerald-500/15 text-emerald-400',
                'amber' => 'bg-amber-500/15 text-amber-400',
                'rose', 'red' => 'bg-rose-500/15 text-rose-400',
                'purple' => 'bg-purple-500/15 text-purple-400',
                'blue' => 'bg-blue-500/15 text-blue-400',
                default => 'bg-brand-600/15 text-brand-400',
            };

            $hoverBorderClass = match($color) {
                'emerald' => 'hover:border-emerald-500/40',
                'amber' => 'hover:border-amber-500/40',
                'rose', 'red' => 'hover:border-rose-500/40',
                'purple' => 'hover:border-purple-500/40',
                'blue' => 'hover:border-blue-500/40',
                default => 'hover:border-brand-600/40',
            };

            $hoverTextClass = match($color) {
                'emerald' => 'group-hover:text-emerald-400',
                'amber' => 'group-hover:text-amber-400',
                'rose', 'red' => 'group-hover:text-rose-400',
                'purple' => 'group-hover:text-purple-400',
                'blue' => 'group-hover:text-blue-400',
                default => 'group-hover:text-brand-400',
            };

            $html .= "<div class='bg-dark-surface border border-dark-border/60 rounded-2xl p-4 shadow-sm flex items-center justify-between {$hoverBorderClass} transition-all group'>";
            $html .= "<div>";
            $html .= "<span class='text-[11px] font-bold text-dark-muted block uppercase tracking-wider'>{$title}</span>";
            $html .= "<div class='text-2xl font-extrabold text-white mt-1 {$hoverTextClass} transition-colors'>{$val}</div>";
            if ($subtitle !== null) {
                $html .= "<span class='text-[11px] text-dark-muted block mt-0.5'>{$subtitle}</span>";
            }
            $html .= "</div>";
            $html .= "<div class='w-11 h-11 rounded-xl {$iconBgClass} flex items-center justify-center text-lg flex-shrink-0 transition-transform group-hover:scale-110'>";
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
            return $assetLinks . "<div class='bg-dark-surface border border-dark-border rounded-xl p-8 text-center text-dark-muted text-base shadow-md'>"
                . sanitize($msg) .
                "</div>";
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
        $html .= "<div class='bg-dark-surface border border-dark-border rounded-xl shadow-md data-table-container' data-table-container data-table-view-mode='table' data-bulk-url='{$bulkUrlAttr}' data-msg-bulk-title='{$bulkTitleAttr}' data-msg-bulk-text='{$bulkTextAttr}'>";

        $html .= $this->renderToolbarWidgets($table);
        $html .= $this->renderBulkBar($table);

        $html .= "<div class='overflow-x-auto transition-all' data-table-view='table'>";
        $html .= "<table class='w-full text-left text-sm'>";
        $html .= "<thead class='bg-dark-bg/80 text-dark-muted uppercase tracking-wider font-bold text-xs border-b border-dark-border'><tr>";

        if ($table->isBulkEnabled()) {
            $html .= "<th class='px-4 py-4 text-center select-none w-10'>";
            $selectAllLabel = sanitize(__('admin.common.select_all'));
            $html .= "<input type='checkbox' class='table-checkbox' data-bulk-master aria-label='{$selectAllLabel}'>";
            $html .= "</th>";
        }

        foreach ($columns as $col) {
            $alignClass = $col->align === 'right' ? 'text-right' : ($col->align === 'center' ? 'text-center' : 'text-left');
            $columnKey = sanitize($col->key);
            $sortAttr = $col->sortable ? " data-column-key='{$columnKey}' data-sort-key='{$columnKey}' data-sort-dir='none' aria-sort='none' tabindex='0' class='px-6 py-4 {$alignClass} select-none cursor-pointer hover:text-white transition-colors'" : " data-column-key='{$columnKey}' class='px-6 py-4 {$alignClass}'";
            $sortIcon = $col->sortable ? " <i class='sort-icon fa-solid fa-sort text-dark-muted/40 ml-1 text-xs'></i>" : "";
            $html .= "<th{$sortAttr}>" . sanitize($col->label) . "{$sortIcon}</th>";
        }
        $html .= "</tr></thead>";
        $html .= "<tbody class='divide-y divide-dark-border' data-table-body='table'>";

        foreach ($displayRows as $row) {
            $strValues = array_map(function($v) {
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
            $html .= "<tr class='hover:bg-dark-hover/50 transition-colors' data-table-row data-cat-id='{$rowId}' data-parent-id='{$parentId}' data-depth='{$depth}' data-search-text='{$searchData}'>";

            if ($table->isBulkEnabled()) {
                $html .= "<td class='px-4 py-4 text-center select-none w-10'>";
                $selectLabel = sanitize(__('admin.common.select'));
                $html .= "<input type='checkbox' class='table-checkbox' data-bulk-row value='{$rowId}' aria-label='{$selectLabel}'>";
                $html .= "</td>";
            }

            foreach ($columns as $key => $col) {
                $alignClass = $col->align === 'right' ? 'text-right' : ($col->align === 'center' ? 'text-center' : 'text-left');
                $val = $row[$key] ?? '';
                $formattedVal = $col->formatValue($val, $row);
                $columnKey = sanitize((string)$key);
                $html .= "<td data-column-key='{$columnKey}' class='px-6 py-4 {$alignClass} text-sm'>{$formattedVal}</td>";
            }
            $html .= "</tr>";
        }
        $html .= "</tbody></table></div>";

        $html .= "<div class='hidden p-3 sm:p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 sm:gap-5' data-table-view='cards' data-table-body='cards'>";
        foreach ($displayRows as $row) {
            $strValues = array_map(function($v) {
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

            $html .= "<div class='bg-dark-bg border border-dark-border rounded-xl p-4 sm:p-5 space-y-3.5 hover:border-brand-600/50 transition-all flex flex-col justify-between shadow-sm' data-table-card data-cat-id='{$rowId}' data-sort-id='{$rowId}' data-parent-id='{$parentId}' data-depth='{$depth}' data-search-text='{$searchData}'>";
            $html .= "<div class='space-y-3'>";

            if ($table->isBulkEnabled()) {
                $html .= "<div class='flex items-center justify-between pb-2 border-b border-dark-border/60'>";
                $html .= "<span class='text-xs font-bold text-dark-muted'>" . sanitize(__('admin.common.select')) . "</span>";
                $selectLabel = sanitize(__('admin.common.select'));
                $html .= "<input type='checkbox' class='table-checkbox' data-bulk-row value='{$rowId}' aria-label='{$selectLabel}'>";
                $html .= "</div>";
            }

            foreach ($columns as $key => $col) {
                if ($key === 'actions') continue;
                $label = sanitize($col->label);
                $val = $row[$key] ?? '';
                $formattedVal = $col->formatValue($val, $row);
                $html .= "<div class='flex items-center justify-between text-sm gap-2 min-w-0 overflow-hidden'>
                    <span class='text-xs font-bold uppercase tracking-wider text-dark-muted shrink-0'>{$label}</span>
                    <div class='font-medium text-white text-right truncate min-w-0 flex-1 ml-auto overflow-hidden'>{$formattedVal}</div>
                </div>";
            }
            $html .= "</div>";

            if (isset($columns['actions'])) {
                $val = $row['actions'] ?? '';
                $col = $columns['actions'];
                $formattedVal = $col->formatValue($val, $row);
                $html .= "<div class='pt-3.5 border-t border-dark-border/60 flex items-center justify-end'>{$formattedVal}</div>";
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
