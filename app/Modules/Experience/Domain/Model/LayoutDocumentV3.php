<?php

declare(strict_types=1);

namespace App\Modules\Experience\Domain\Model;

use InvalidArgumentException;
use JsonSerializable;

final class LayoutDocumentV3 implements JsonSerializable
{
    public const SCHEMA_VERSION = 3;
    public const SCOPE_SHELL = 'shell';
    public const SCOPE_PAGE_TYPE = 'page_type';
    public const SCOPE_PAGE_SPECIFIC = 'page_specific';

    public function __construct(
        public readonly string $scope, public readonly string $scopeKey, public readonly string $theme = 'default',
        public array $nodes = [], public array $componentTemplates = [], public array $responsiveOverrides = [],
        public array $settings = [], public readonly int $schemaVersion = self::SCHEMA_VERSION
    ) {
        $validScopes = [self::SCOPE_SHELL, self::SCOPE_PAGE_TYPE, self::SCOPE_PAGE_SPECIFIC];
        if (!in_array($this->scope, $validScopes, true)) {
            throw new InvalidArgumentException("Invalid layout scope: {$this->scope}");
        }
    }

    public static function fromArray(array $data): self
    {
        $schemaVersion = (int)($data['schema_version'] ?? self::SCHEMA_VERSION);
        $scope = (string)($data['scope'] ?? self::SCOPE_PAGE_TYPE);
        $scopeKey = (string)($data['scope_key'] ?? ($data['slug'] ?? 'home'));
        $theme = (string)($data['theme'] ?? 'default');
        $nodes = (array)($data['nodes'] ?? []);
        $componentTemplates = (array)($data['component_templates'] ?? []);
        $responsiveOverrides = (array)($data['responsive_overrides'] ?? []);
        $settings = (array)($data['settings'] ?? []);

        if (empty($nodes) && !empty($data['sections'])) {
            $nodes = self::convertLegacySectionsToNodes((array)$data['sections']);
        }

        return new self($scope, $scopeKey, $theme, $nodes, $componentTemplates, $responsiveOverrides, $settings, $schemaVersion);
    }

    public static function validate(array $data): array
    {
        $errors = [];
        $scope = (string)($data['scope'] ?? self::SCOPE_PAGE_TYPE);
        $validScopes = [self::SCOPE_SHELL, self::SCOPE_PAGE_TYPE, self::SCOPE_PAGE_SPECIFIC];
        if (!in_array($scope, $validScopes, true)) {
            $errors[] = "Geçersiz scope: {$scope}";
        }

        if (!isset($data['nodes']) || !is_array($data['nodes'])) {
            if (!isset($data['sections']) || !is_array($data['sections'])) {
                $errors[] = "Tasarım belgesi 'nodes' veya 'sections' yapısı içermelidir.";
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    public static function convertLegacySectionsToNodes(array $sections): array
    {
        $nodes = [];
        foreach ($sections as $sectionIndex => $section) {
            $sectionId = (string)($section['id'] ?? "section-{$sectionIndex}");
            $sectionNode = [
                'id' => $sectionId,
                'type' => 'container',
                'role' => 'section',
                'props' => (array)($section['settings'] ?? []),
                'children' => [],
            ];

            foreach ((array)($section['rows'] ?? []) as $rowIndex => $row) {
                $rowId = (string)($row['id'] ?? "{$sectionId}-row-{$rowIndex}");
                $rowNode = [
                    'id' => $rowId,
                    'type' => 'container',
                    'role' => 'row',
                    'props' => (array)($row['settings'] ?? []),
                    'children' => [],
                ];

                foreach ((array)($row['columns'] ?? []) as $colIndex => $column) {
                    $colId = (string)($column['id'] ?? "{$rowId}-col-{$colIndex}");
                    $colNode = [
                        'id' => $colId,
                        'type' => 'container',
                        'role' => 'column',
                        'props' => (array)($column['settings'] ?? []),
                        'children' => [],
                    ];

                    $widgets = $column['widgets'] ?? ($column['components'] ?? []);
                    foreach ((array)$widgets as $wIndex => $widget) {
                        $widgetId = (string)($widget['id'] ?? "{$colId}-widget-{$wIndex}");
                        $componentName = (string)($widget['component'] ?? ($widget['name'] ?? 'custom-html'));
                        $colNode['children'][] = [
                            'id' => $widgetId,
                            'type' => 'component',
                            'name' => $componentName,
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

            $childRows = (array)($sectionNode['children'] ?? []);
            foreach ($childRows as $rIndex => $childRow) {
                if (($childRow['role'] ?? '') === 'row' || ($childRow['type'] ?? '') === 'container') {
                    $rowId = (string)($childRow['id'] ?? "{$sectionId}-row-{$rIndex}");
                    $rowSettings = (array)($childRow['props'] ?? []);
                    $columns = [];

                    $childCols = (array)($childRow['children'] ?? []);
                    foreach ($childCols as $cIndex => $childCol) {
                        if (($childCol['role'] ?? '') === 'column' || ($childCol['type'] ?? '') === 'container') {
                            $colId = (string)($childCol['id'] ?? "{$rowId}-col-{$cIndex}");
                            $colSettings = (array)($childCol['props'] ?? []);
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
                            $columns[] = ['id' => $colId, 'settings' => $colSettings, 'widgets' => $widgets];
                        }
                    }
                    $rows[] = ['id' => $rowId, 'settings' => $rowSettings, 'columns' => $columns];
                }
            }

            $sections[] = ['id' => $sectionId, 'settings' => $sectionSettings, 'rows' => $rows];
        }

        return $sections;
    }

    private static function extractSectionNodes(array $nodes): array
    {
        $sections = [];
        foreach ($nodes as $node) {
            $role = (string)($node['role'] ?? '');
            $id = (string)($node['id'] ?? '');
            if ($role === 'section' || str_starts_with($id, 'sec-') || str_starts_with($id, 'section-')) {
                $sections[] = $node;
            } elseif (!empty($node['children']) && is_array($node['children'])) {
                $nested = self::extractSectionNodes($node['children']);
                foreach ($nested as $n) {
                    $sections[] = $n;
                }
            }
        }
        return $sections;
    }

    public function findNode(string $nodeId): ?array
    {
        return self::searchNodeInList($this->nodes, $nodeId);
    }

    private static function searchNodeInList(array $nodes, string $nodeId): ?array
    {
        foreach ($nodes as $node) {
            if (($node['id'] ?? '') === $nodeId) {
                return $node;
            }
            if (!empty($node['children']) && is_array($node['children'])) {
                $found = self::searchNodeInList($node['children'], $nodeId);
                if ($found !== null) {
                    return $found;
                }
            }
        }
        return null;
    }

    public function removeNode(string $nodeId): bool
    {
        $removed = false;
        $this->nodes = self::removeNodeFromList($this->nodes, $nodeId, $removed);
        return $removed;
    }

    private static function removeNodeFromList(array $nodes, string $nodeId, bool &$removed): array
    {
        $result = [];
        foreach ($nodes as $node) {
            if (($node['id'] ?? '') === $nodeId) {
                $removed = true;
                continue;
            }
            if (!empty($node['children']) && is_array($node['children'])) {
                $node['children'] = self::removeNodeFromList($node['children'], $nodeId, $removed);
            }
            $result[] = $node;
        }
        return $result;
    }

    public function moveNode(string $nodeId, ?string $targetParentId, int $targetIndex): bool
    {
        $node = $this->findNode($nodeId);
        if ($node === null) {
            return false;
        }

        if ($targetParentId === $nodeId) {
            return false;
        }

        $this->removeNode($nodeId);

        if ($targetParentId === null || $targetParentId === '') {
            $targetIndex = max(0, min($targetIndex, count($this->nodes)));
            array_splice($this->nodes, $targetIndex, 0, [$node]);
            return true;
        }

        $inserted = false;
        $this->nodes = self::insertNodeIntoParent($this->nodes, $targetParentId, $node, $targetIndex, $inserted);
        return $inserted;
    }

    private static function insertNodeIntoParent(array $nodes, string $parentId, array $nodeToInsert, int $index, bool &$inserted): array
    {
        foreach ($nodes as &$node) {
            if (($node['id'] ?? '') === $parentId) {
                if (!isset($node['children']) || !is_array($node['children'])) {
                    $node['children'] = [];
                }
                $safeIndex = max(0, min($index, count($node['children'])));
                array_splice($node['children'], $safeIndex, 0, [$nodeToInsert]);
                $inserted = true;
                return $nodes;
            }
            if (!empty($node['children']) && is_array($node['children'])) {
                $node['children'] = self::insertNodeIntoParent($node['children'], $parentId, $nodeToInsert, $index, $inserted);
                if ($inserted) {
                    return $nodes;
                }
            }
        }
        return $nodes;
    }

    public function toArray(): array
    {
        return [
            'schema_version' => $this->schemaVersion, 'scope' => $this->scope, 'scope_key' => $this->scopeKey,
            'theme' => $this->theme, 'nodes' => $this->nodes, 'component_templates' => $this->componentTemplates,
            'responsive_overrides' => $this->responsiveOverrides, 'settings' => $this->settings,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
