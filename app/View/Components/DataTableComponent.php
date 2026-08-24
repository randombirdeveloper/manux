<?php

declare(strict_types=1);

namespace App\View\Components;

use App\I18n\Translator;

class DataTableComponent
{
    private Translator $translator;

    public function __construct(?Translator $translator = null)
    {
        $this->translator = $translator ?? new Translator();
    }

    public function render(array $columns, array $items, array $actions = [], array $pagination = []): string
    {
        $html = '<div class="card"><div class="card-body p-0"><div style="overflow-x: auto;"><table class="table">';
        $html .= '<thead><tr>';

        foreach ($columns as $col) {
            $label = htmlspecialchars($col['label'] ?? '');
            $html .= "<th>{$label}</th>";
        }

        if (!empty($actions)) {
            $actionsHeader = htmlspecialchars($this->translator->trans('admin.common.actions'));
            $html .= "<th class=\"text-right\">{$actionsHeader}</th>";
        }

        $html .= '</tr></thead><tbody>';

        if (empty($items)) {
            $noDataText = htmlspecialchars($this->translator->trans('admin.common.no_records_found'));
            $colCount = count($columns) + (!empty($actions) ? 1 : 0);
            $html .= "<tr><td colspan=\"{$colCount}\" class=\"text-center py-6 text-muted\">{$noDataText}</td></tr>";
        } else {
            foreach ($items as $item) {
                $html .= '<tr>';
                foreach ($columns as $col) {
                    $key = $col['key'] ?? '';
                    $val = is_object($item) ? ($item->$key ?? '') : ($item[$key] ?? '');
                    if (isset($col['formatter']) && is_callable($col['formatter'])) {
                        $val = call_user_func($col['formatter'], $val, $item);
                    } else {
                        $val = htmlspecialchars((string)$val);
                    }
                    $html .= "<td>{$val}</td>";
                }

                if (!empty($actions)) {
                    $html .= '<td class="text-right flex justify-end gap-2">';
                    foreach ($actions as $action) {
                        $label = htmlspecialchars($action['label'] ?? '');
                        $type = $action['type'] ?? 'secondary';
                        $url = $action['url'] ?? '#';
                        if (is_callable($url)) {
                            $url = call_user_func($url, $item);
                        }
                        $html .= "<a href=\"{$url}\" class=\"btn btn-sm btn-{$type}\">{$label}</a>";
                    }
                    $html .= '</td>';
                }
                $html .= '</tr>';
            }
        }

        $html .= '</tbody></table></div></div>';

        if (!empty($pagination) && ($pagination['total_pages'] ?? 1) > 1) {
            $currentPage = (int)($pagination['current_page'] ?? 1);
            $totalPages = (int)($pagination['total_pages'] ?? 1);
            $html .= '<div class="card-footer flex justify-between items-center"><span class="text-sm text-secondary">';
            $pageText = $this->translator->trans('admin.common.page_of', ['current' => (string)$currentPage, 'total' => (string)$totalPages]);
            $html .= htmlspecialchars($pageText) . '</span><div class="flex gap-1">';

            for ($p = 1; $p <= $totalPages; $p++) {
                $btnClass = $p === $currentPage ? 'btn-primary' : 'btn-ghost';
                $html .= "<a href=\"?page={$p}\" class=\"btn btn-sm {$btnClass}\">{$p}</a>";
            }
            $html .= '</div></div>';
        }

        $html .= '</div>';
        return $html;
    }
}
