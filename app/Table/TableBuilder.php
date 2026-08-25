<?php

declare(strict_types=1);

namespace App\Table;

use App\Form\FormBuilder;

class TableBuilder
{
    private array $columns = [];
    private array $rows = [];
    private string $emptyMessage = 'No records found.';
    private bool $showWidgets = true;
    private bool $enableSearchWidget = true;
    private bool $enableSortWidget = true;
    private bool $enableViewToggle = true;

    public static function create(): self
    {
        return new self();
    }

    public function addColumn(string $key, string $label, ?callable $formatter = null, string $align = 'left', bool $sortable = true): self
    {
        $this->columns[$key] = [
            'key' => $key,
            'label' => $label,
            'formatter' => $formatter,
            'align' => $align,
            'sortable' => $sortable,
        ];
        return $this;
    }

    public function setRows(array $rows): self
    {
        $this->rows = $rows;
        return $this;
    }

    public function addRow(array $row): self
    {
        $this->rows[] = $row;
        return $this;
    }

    public function setEmptyMessage(string $msg): self
    {
        $this->emptyMessage = $msg;
        return $this;
    }

    public function setWidgets(bool $search = true, bool $sort = true, bool $viewToggle = true): self
    {
        $this->enableSearchWidget = $search;
        $this->enableSortWidget = $sort;
        $this->enableViewToggle = $viewToggle;
        $this->showWidgets = $search || $sort || $viewToggle;
        return $this;
    }

    public function renderToolbarWidgets(): string
    {
        if (!$this->showWidgets) {
            return '';
        }

        $html = "<div class='p-4 bg-dark-bg/40 border-b border-dark-border flex flex-col md:flex-row md:items-center justify-between gap-3 select-none'>";

        // --- Left: Search Filter Widget via FormBuilder ---
        $html .= "<div class='flex-1 max-w-md'>";
        if ($this->enableSearchWidget) {
            $html .= FormBuilder::create('#', 'GET')
                ->setWrapForm(false)
                ->text('table_search', [
                    'label' => '',
                    'placeholder' => 'Search records...',
                    'icon' => 'fa-magnifying-glass',
                    'class' => 'py-2 rounded-xl text-xs data-table-search',
                ])
                ->renderFieldsOnly();
        }
        $html .= "</div>";

        // --- Right: Sort Dropdown & Layout View Toggle Widgets ---
        $html .= "<div class='flex items-center gap-3 flex-wrap md:flex-nowrap justify-end'>";

        // Sort Dropdown Widget
        if ($this->enableSortWidget) {
            $sortOptions = ['' => 'Sort by column...'];
            foreach ($this->columns as $col) {
                if ($col['sortable']) {
                    $sortOptions[$col['key'] . '_asc'] = $col['label'] . ' (ASC)';
                    $sortOptions[$col['key'] . '_desc'] = $col['label'] . ' (DESC)';
                }
            }

            $html .= "<div class='w-48'>";
            $html .= FormBuilder::create('#', 'GET')
                ->setWrapForm(false)
                ->select('table_sort', $sortOptions, [
                    'label' => '',
                    'icon' => 'fa-arrow-down-short-wide',
                    'class' => 'py-2 rounded-xl text-xs data-table-sort-select',
                ])
                ->renderFieldsOnly();
            $html .= "</div>";
        }

        // Layout View Toggle Widget (Table View vs Card Grid View)
        if ($this->enableViewToggle) {
            $html .= "<div class='flex items-center bg-dark-bg border border-dark-border rounded-xl p-1 gap-1'>";
            $html .= "<button type='button' data-table-view-toggle='table' title='Table Layout View' class='px-3 py-1.5 rounded-lg text-xs font-semibold transition-all bg-brand-600 text-white shadow-sm flex items-center gap-1.5'>";
            $html .= "<i class='fa-solid fa-table-cells-large text-[11px]'></i><span class='hidden sm:inline'>Table</span>";
            $html .= "</button>";
            $html .= "<button type='button' data-table-view-toggle='cards' title='Card Grid Layout View' class='px-3 py-1.5 rounded-lg text-xs font-semibold transition-all text-dark-muted hover:text-white hover:bg-dark-hover flex items-center gap-1.5'>";
            $html .= "<i class='fa-solid fa-border-all text-[11px]'></i><span class='hidden sm:inline'>Cards</span>";
            $html .= "</button>";
            $html .= "</div>";
        }

        $html .= "</div>";
        $html .= "</div>";

        return $html;
    }

    public function render(): string
    {
        if (empty($this->rows)) {
            return "<div class='bg-dark-surface border border-dark-border rounded-xl p-8 text-center text-dark-muted text-sm shadow-md'>"
                . htmlspecialchars($this->emptyMessage) .
                "</div>";
        }

        $html = "<div class='bg-dark-surface border border-dark-border rounded-xl overflow-hidden shadow-md data-table-container' data-table-view-mode='table'>";
        
        // Render Top Widgets Bar
        $html .= $this->renderToolbarWidgets();

        // --- 1. Table View Mode Container ---
        $html .= "<div class='overflow-x-auto transition-all' data-table-view='table'>";
        $html .= "<table class='w-full text-left text-xs'>";
        $html .= "<thead class='bg-dark-bg/80 text-dark-muted uppercase tracking-wider font-semibold border-b border-dark-border'><tr>";
        foreach ($this->columns as $col) {
            $alignClass = $col['align'] === 'right' ? 'text-right' : ($col['align'] === 'center' ? 'text-center' : 'text-left');
            $sortAttr = $col['sortable'] ? " data-sort-key='" . htmlspecialchars($col['key']) . "' data-sort-dir='none' class='px-6 py-3.5 {$alignClass} select-none cursor-pointer hover:text-white transition-colors'" : " class='px-6 py-3.5 {$alignClass}'";
            $sortIcon = $col['sortable'] ? " <i class='sort-icon fa-solid fa-sort text-dark-muted/40 ml-1 text-[10px]'></i>" : "";
            $html .= "<th{$sortAttr}>" . htmlspecialchars($col['label']) . "{$sortIcon}</th>";
        }
        $html .= "</tr></thead>";
        $html .= "<tbody class='divide-y divide-dark-border' data-table-body='table'>";
        
        foreach ($this->rows as $row) {
            $searchData = htmlspecialchars(strtolower(implode(' ', array_map('strip_tags', array_map('strval', $row)))));
            $html .= "<tr class='hover:bg-dark-hover/50 transition-colors' data-table-row data-search-text='{$searchData}'>";
            foreach ($this->columns as $key => $col) {
                $alignClass = $col['align'] === 'right' ? 'text-right' : ($col['align'] === 'center' ? 'text-center' : 'text-left');
                $val = $row[$key] ?? '';
                if ($col['formatter'] !== null) {
                    $formattedVal = call_user_func($col['formatter'], $val, $row);
                } else {
                    $formattedVal = htmlspecialchars((string)$val);
                }
                $html .= "<td class='px-6 py-4 {$alignClass}'>{$formattedVal}</td>";
            }
            $html .= "</tr>";
        }
        $html .= "</tbody></table></div>";

        // --- 2. Card Grid View Mode Container (Hidden by default when view mode is 'table', visible when mode is 'cards') ---
        $html .= "<div class='hidden p-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4' data-table-view='cards' data-table-body='cards'>";
        foreach ($this->rows as $row) {
            $searchData = htmlspecialchars(strtolower(implode(' ', array_map('strip_tags', array_map('strval', $row)))));
            $html .= "<div class='bg-dark-bg border border-dark-border rounded-xl p-4 space-y-3 hover:border-brand-600/50 transition-all flex flex-col justify-between' data-table-card data-search-text='{$searchData}'>";
            $html .= "<div class='space-y-2.5'>";
            foreach ($this->columns as $key => $col) {
                if ($key === 'actions') continue;
                $label = htmlspecialchars($col['label']);
                $val = $row[$key] ?? '';
                if ($col['formatter'] !== null) {
                    $formattedVal = call_user_func($col['formatter'], $val, $row);
                } else {
                    $formattedVal = htmlspecialchars((string)$val);
                }
                $html .= "<div class='flex items-center justify-between text-xs'>
                    <span class='text-[11px] font-bold uppercase tracking-wider text-dark-muted'>{$label}</span>
                    <div class='font-medium text-white text-right'>{$formattedVal}</div>
                </div>";
            }
            $html .= "</div>";

            // Card Actions Footer
            if (isset($this->columns['actions'])) {
                $val = $row['actions'] ?? '';
                $col = $this->columns['actions'];
                $formattedVal = $col['formatter'] !== null ? call_user_func($col['formatter'], $val, $row) : htmlspecialchars((string)$val);
                $html .= "<div class='pt-3 border-t border-dark-border/60 flex items-center justify-end'>{$formattedVal}</div>";
            }
            $html .= "</div>";
        }
        $html .= "</div>";

        $html .= "</div>";
        return $html;
    }
}
