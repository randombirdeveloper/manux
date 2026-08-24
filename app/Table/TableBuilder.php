<?php

declare(strict_types=1);

namespace App\Table;

class TableBuilder
{
    private array $columns = [];
    private array $rows = [];
    private string $emptyMessage = 'No records found.';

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

    public function render(): string
    {
        if (empty($this->rows)) {
            return "<div class='bg-dark-surface border border-dark-border rounded-xl p-8 text-center text-dark-muted text-sm shadow-md'>"
                . htmlspecialchars($this->emptyMessage) .
                "</div>";
        }

        $html = "<div class='bg-dark-surface border border-dark-border rounded-xl overflow-hidden shadow-md'>";
        
        // --- Desktop Table View (hidden on mobile, visible on md+) ---
        $html .= "<div class='hidden md:block overflow-x-auto'>";
        $html .= "<table class='w-full text-left text-xs'>";
        $html .= "<thead class='bg-dark-bg/80 text-dark-muted uppercase tracking-wider font-semibold border-b border-dark-border'><tr>";
        foreach ($this->columns as $col) {
            $alignClass = $col['align'] === 'right' ? 'text-right' : ($col['align'] === 'center' ? 'text-center' : 'text-left');
            $sortAttr = $col['sortable'] ? " data-sort-key='" . htmlspecialchars($col['key']) . "' data-sort-dir='none' class='px-6 py-3.5 {$alignClass} select-none cursor-pointer hover:text-white transition-colors'" : " class='px-6 py-3.5 {$alignClass}'";
            $sortIcon = $col['sortable'] ? " <i class='sort-icon fa-solid fa-sort text-dark-muted/40 ml-1 text-[10px]'></i>" : "";
            $html .= "<th{$sortAttr}>" . htmlspecialchars($col['label']) . "{$sortIcon}</th>";
        }
        $html .= "</tr></thead>";
        $html .= "<tbody class='divide-y divide-dark-border'>";
        
        foreach ($this->rows as $row) {
            $html .= "<tr class='hover:bg-dark-hover/50 transition-colors'>";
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

        // --- Mobile Responsive Card List View (visible on mobile, hidden on md+) ---
        $html .= "<div class='block md:hidden p-4 space-y-4 divide-y divide-dark-border'>";
        foreach ($this->rows as $index => $row) {
            $paddingClass = $index > 0 ? 'pt-4' : '';
            $html .= "<div class='space-y-2.5 {$paddingClass}'>";
            foreach ($this->columns as $key => $col) {
                $label = htmlspecialchars($col['label']);
                $val = $row[$key] ?? '';
                if ($col['formatter'] !== null) {
                    $formattedVal = call_user_func($col['formatter'], $val, $row);
                } else {
                    $formattedVal = htmlspecialchars((string)$val);
                }
                if ($key === 'actions' || $col['align'] === 'right') {
                    $html .= "<div class='flex items-center justify-between pt-2 border-t border-dark-border/40'>
                        <span class='text-[11px] font-bold uppercase tracking-wider text-dark-muted'>{$label}</span>
                        <div>{$formattedVal}</div>
                    </div>";
                } else {
                    $html .= "<div class='flex items-center justify-between text-xs'>
                        <span class='text-[11px] font-bold uppercase tracking-wider text-dark-muted'>{$label}</span>
                        <div class='font-medium text-white text-right'>{$formattedVal}</div>
                    </div>";
                }
            }
            $html .= "</div>";
        }
        $html .= "</div>";

        $html .= "</div>";
        return $html;
    }
}
