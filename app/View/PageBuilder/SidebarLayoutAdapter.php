<?php

declare(strict_types=1);

namespace App\View\PageBuilder;

final class SidebarLayoutAdapter
{
    public static function adapt(array $layoutData): array
    {
        if (empty($layoutData['sections']) || !is_array($layoutData['sections'])) {
            return $layoutData;
        }

        $adapted = $layoutData;
        $extractedSidebarWidgets = [];

        foreach ($adapted['sections'] as &$section) {
            if (empty($section['rows']) || !is_array($section['rows'])) {
                continue;
            }

            foreach ($section['rows'] as &$row) {
                if (empty($row['columns']) || !is_array($row['columns'])) {
                    continue;
                }

                $hasSidebarCol = false;
                $hasMainCol = false;

                foreach ($row['columns'] as $col) {
                    $colId = (string)($col['id'] ?? '');
                    $span = (int)($col['settings']['span'] ?? 12);
                    if (str_contains($colId, 'sidebar') || str_contains($colId, 'side') || $span <= 4) {
                        $hasSidebarCol = true;
                    }
                    if ($span >= 8 || str_contains($colId, 'main') || str_contains($colId, 'content')) {
                        $hasMainCol = true;
                    }
                }

                if ($hasSidebarCol && $hasMainCol) {
                    $newColumns = [];
                    foreach ($row['columns'] as $col) {
                        $colId = (string)($col['id'] ?? '');
                        $span = (int)($col['settings']['span'] ?? 12);
                        $wKey = isset($col['widgets']) ? 'widgets' : (isset($col['components']) ? 'components' : null);
                        $widgets = $wKey !== null && is_array($col[$wKey]) ? $col[$wKey] : [];

                        if (str_contains($colId, 'sidebar') || str_contains($colId, 'side') || $span <= 4) {
                            foreach ($widgets as $widget) {
                                $extractedSidebarWidgets[] = $widget;
                            }
                        } else {
                            if (!isset($col['settings'])) {
                                $col['settings'] = [];
                            }
                            $col['settings']['span'] = 12;
                            $newColumns[] = $col;
                        }
                    }

                    if (!empty($newColumns)) {
                        $row['columns'] = $newColumns;
                    }
                }
            }
            unset($row);
        }
        unset($section);

        if (!empty($extractedSidebarWidgets)) {
            $adapted['sections'][] = [
                'id' => 'sec-sidebar-adapted-widgets',
                'settings' => [
                    'background' => 'transparent',
                    'full_width' => false,
                ],
                'rows' => [
                    [
                        'id' => 'row-sidebar-adapted-widgets',
                        'columns' => [
                            [
                                'id' => 'col-sidebar-adapted-widgets',
                                'settings' => ['span' => 12],
                                'widgets' => $extractedSidebarWidgets,
                            ],
                        ],
                    ],
                ],
            ];
        }

        return $adapted;
    }
}
