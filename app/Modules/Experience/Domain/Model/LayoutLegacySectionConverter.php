<?php

declare(strict_types=1);

namespace App\Modules\Experience\Domain\Model;

final class LayoutLegacySectionConverter
{
    public static function convertLegacySectionsToNodes(array $sections): array
    {
        $nodes = [];
        foreach ($sections as $sectionIndex => $section) {
            $sectionId = (string)($section['id'] ?? "section-{$sectionIndex}");
            $sectionNode = ['id' => $sectionId, 'type' => 'container', 'role' => 'section', 'props' => (array)($section['settings'] ?? []), 'children' => []];

            foreach ((array)($section['rows'] ?? []) as $rowIndex => $row) {
                $rowId = (string)($row['id'] ?? "{$sectionId}-row-{$rowIndex}");
                $rowNode = ['id' => $rowId, 'type' => 'container', 'role' => 'row', 'props' => (array)($row['settings'] ?? []), 'children' => []];

                foreach ((array)($row['columns'] ?? []) as $colIndex => $column) {
                    $colId = (string)($column['id'] ?? "{$rowId}-col-{$colIndex}");
                    $colNode = ['id' => $colId, 'type' => 'container', 'role' => 'column', 'props' => (array)($column['settings'] ?? []), 'children' => []];

                    $widgets = $column['widgets'] ?? ($column['components'] ?? []);
                    foreach ((array)$widgets as $wIndex => $widget) {
                        $colNode['children'][] = [
                            'id' => (string)($widget['id'] ?? "{$colId}-widget-{$wIndex}"),
                            'type' => 'component',
                            'name' => (string)($widget['component'] ?? ($widget['name'] ?? 'custom-html')),
                            'props' => (array)($widget['props'] ?? []),
                        ];
                    }
                    $rowNode['children'][] = $colNode;
                }
                $sectionNode['children'][] = $rowNode;
            }
            $nodes[] = $sectionNode;
        }
        return $nodes;
    }

    public static function convertNodesToSections(array $nodes): array
    {
        $sectionNodes = self::extractSectionNodes($nodes);
        $sections = [];

        foreach ($sectionNodes as $sIndex => $sectionNode) {
            $sectionId = (string)($sectionNode['id'] ?? "sec-{$sIndex}");
            $sectionSettings = (array)($sectionNode['props'] ?? []);
            $rows = [];

            foreach ((array)($sectionNode['children'] ?? []) as $rIndex => $childRow) {
                if (($childRow['role'] ?? '') === 'row' || ($childRow['type'] ?? '') === 'container') {
                    $rowId = (string)($childRow['id'] ?? "{$sectionId}-row-{$rIndex}");
                    $columns = [];

                    foreach ((array)($childRow['children'] ?? []) as $cIndex => $childCol) {
                        if (($childCol['role'] ?? '') === 'column' || ($childCol['type'] ?? '') === 'container') {
                            $colId = (string)($childCol['id'] ?? "{$rowId}-col-{$cIndex}");
                            $widgets = [];

                            foreach ((array)($childCol['children'] ?? []) as $w) {
                                if (($w['type'] ?? '') === 'component') {
                                    $widgets[] = [
                                        'id' => (string)($w['id'] ?? uniqid('w_', false)),
                                        'component' => (string)($w['name'] ?? ($w['component'] ?? 'custom-html')),
                                        'props' => (array)($w['props'] ?? []),
                                    ];
                                }
                            }
                            $columns[] = ['id' => $colId, 'settings' => (array)($childCol['props'] ?? []), 'widgets' => $widgets];
                        }
                    }
                    $rows[] = ['id' => $rowId, 'settings' => (array)($childRow['props'] ?? []), 'columns' => $columns];
                }
            }
            $sections[] = ['id' => $sectionId, 'settings' => $sectionSettings, 'rows' => $rows];
        }
        return $sections;
    }

    public static function extractSectionNodes(array $nodes): array
    {
        $sections = [];
        foreach ($nodes as $node) {
            $role = (string)($node['role'] ?? '');
            $id = (string)($node['id'] ?? '');
            if ($role === 'section' || str_starts_with($id, 'sec-') || str_starts_with($id, 'section-')) {
                $sections[] = $node;
            } elseif (!empty($node['children']) && is_array($node['children'])) {
                foreach (self::extractSectionNodes($node['children']) as $nested) {
                    $sections[] = $nested;
                }
            }
        }
        return $sections;
    }
}
