<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Core\FileLoader;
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
        $headerLabels = [];
        foreach ($columns as $col) {
            $headerLabels[] = sanitize($col['label'] ?? '');
        }

        $hasActions = !empty($actions);
        $actionsHeader = $hasActions ? sanitize($this->translator->trans('admin.common.actions')) : '';
        $isEmpty = empty($items);
        $noDataText = $isEmpty ? sanitize($this->translator->trans('admin.common.no_records_found')) : '';
        $colCount = count($columns) + ($hasActions ? 1 : 0);

        $renderedRows = [];
        if (!$isEmpty) {
            foreach ($items as $item) {
                $cells = [];
                foreach ($columns as $col) {
                    $key = $col['key'] ?? '';
                    $val = is_object($item) ? ($item->$key ?? '') : ($item[$key] ?? '');
                    if (isset($col['formatter']) && is_callable($col['formatter'])) {
                        $val = call_user_func($col['formatter'], $val, $item);
                    } else {
                        $val = sanitize((string)$val);
                    }
                    $cells[] = (string)$val;
                }

                $rowActions = [];
                if ($hasActions) {
                    foreach ($actions as $action) {
                        $url = $action['url'] ?? '#';
                        if (is_callable($url)) {
                            $url = call_user_func($url, $item);
                        }
                        $rowActions[] = [
                            'label' => sanitize($action['label'] ?? ''),
                            'type' => (string)($action['type'] ?? 'secondary'),
                            'url' => (string)$url,
                        ];
                    }
                }

                $renderedRows[] = [
                    'cells' => $cells,
                    'actions' => $rowActions,
                ];
            }
        }

        $hasPagination = !empty($pagination) && ($pagination['total_pages'] ?? 1) > 1;
        $pageText = '';
        $pages = [];
        if ($hasPagination) {
            $currentPage = (int)($pagination['current_page'] ?? 1);
            $totalPages = (int)$pagination['total_pages'];
            $pageText = sanitize($this->translator->trans('admin.common.page_of', ['current' => (string)$currentPage, 'total' => (string)$totalPages]));
            for ($p = 1; $p <= $totalPages; $p++) {
                $pages[] = [
                    'num' => $p,
                    'btnClass' => $p === $currentPage ? 'btn-primary' : 'btn-ghost',
                ];
            }
        }

        return FileLoader::capture('theme.default.block.core.data_table', [
            'headerLabels' => $headerLabels,
            'hasActions' => $hasActions,
            'actionsHeader' => $actionsHeader,
            'isEmpty' => $isEmpty,
            'noDataText' => $noDataText,
            'colCount' => $colCount,
            'renderedRows' => $renderedRows,
            'hasPagination' => $hasPagination,
            'pageText' => $pageText,
            'pages' => $pages,
        ]);
    }
}
