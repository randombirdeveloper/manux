<?php

declare(strict_types=1);

namespace App\View\PageBuilder;

final class SidebarLayoutAdapter
{
    public static function adapt(array $layoutData, string $position = 'bottom'): array
    {
        if (empty($layoutData['sections']) || !is_array($layoutData['sections'])) {
            return $layoutData;
        }

        if ($position === 'side') {
            return self::adaptToSide($layoutData);
        }

        return self::adaptToBottom($layoutData);
    }

    private static function adaptToBottom(array $layoutData): array
    {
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
                            if (isset($col['settings']['span_wide'])) {
                                $col['settings']['span_wide'] = 12;
                            }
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
            $hasAdaptedSection = false;
            foreach ($adapted['sections'] as $sec) {
                if (($sec['id'] ?? '') === 'sec-sidebar-adapted-widgets') {
                    $hasAdaptedSection = true;
                    break;
                }
            }
            if (!$hasAdaptedSection) {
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
        }

        return $adapted;
    }

    private static function adaptToSide(array $layoutData): array
    {
        $adapted = $layoutData;
        $extractedWidgets = [];
        $remainingSections = [];

        foreach ($adapted['sections'] as $section) {
            if (($section['id'] ?? '') === 'sec-sidebar-adapted-widgets') {
                $rows = $section['rows'] ?? [];
                foreach ($rows as $row) {
                    $cols = $row['columns'] ?? [];
                    foreach ($cols as $col) {
                        $wKey = isset($col['widgets']) ? 'widgets' : (isset($col['components']) ? 'components' : null);
                        if ($wKey !== null && is_array($col[$wKey])) {
                            foreach ($col[$wKey] as $w) {
                                $extractedWidgets[] = $w;
                            }
                        }
                    }
                }
                continue;
            }
            $remainingSections[] = $section;
        }

        $adapted['sections'] = $remainingSections;

        if (!empty($extractedWidgets)) {
            $restored = false;
            foreach ($adapted['sections'] as &$section) {
                if (empty($section['rows']) || !is_array($section['rows'])) {
                    continue;
                }
                foreach ($section['rows'] as &$row) {
                    if (empty($row['columns']) || !is_array($row['columns'])) {
                        continue;
                    }
                    foreach ($row['columns'] as &$col) {
                        $colId = (string)($col['id'] ?? '');
                        $span = (int)($col['settings']['span'] ?? 12);
                        if (str_contains($colId, 'main') || str_contains($colId, 'content') || $span === 12) {
                            if (!isset($col['settings'])) {
                                $col['settings'] = [];
                            }
                            $col['settings']['span'] = 8;
                            if (isset($col['settings']['span_wide'])) {
                                $col['settings']['span_wide'] = 8;
                            }
                            $restored = true;
                            break;
                        }
                    }
                    unset($col);

                    if ($restored) {
                        $row['columns'][] = [
                            'id' => 'col-sidebar',
                            'settings' => ['span' => 4, 'span_wide' => 4],
                            'widgets' => $extractedWidgets,
                        ];
                        break 2;
                    }
                }
                unset($row);
            }
            unset($section);
        }

        return $adapted;
    }
}
