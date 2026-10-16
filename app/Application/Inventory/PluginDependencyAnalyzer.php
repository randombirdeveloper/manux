<?php

declare(strict_types=1);

namespace App\Application\Inventory;

final class PluginDependencyAnalyzer
{
    public function __construct(
        private readonly string $rootDir
    ) {
    }

    public function analyze(): array
    {
        $manifests = $this->loadAllManifests();
        $nodes = [];
        $edges = [];
        $conflicts = [];
        $missing = [];
        $ids = array_keys($manifests);

        foreach ($manifests as $id => $manifest) {
            $required = (array)($manifest['dependencies']['required'] ?? []);
            $optional = (array)($manifest['dependencies']['optional'] ?? []);
            $conflictList = (array)($manifest['dependencies']['conflicts'] ?? []);

            $nodes[$id] = [
                'id' => $id,
                'name' => (string)($manifest['name'] ?? $id),
                'type' => (string)($manifest['type'] ?? 'plugin'),
                'version' => (string)($manifest['version'] ?? '1.0.0'),
                'path' => $manifest['_path'],
                'capabilities' => (array)($manifest['capabilities'] ?? []),
                'required' => $required,
                'optional' => $optional,
                'conflicts' => $conflictList,
            ];

            foreach ($required as $depId) {
                $depId = (string)$depId;
                $edges[] = ['source' => $id, 'target' => $depId, 'type' => 'required'];
                if (!in_array($depId, $ids, true)) {
                    $missing[] = ['source' => $id, 'target' => $depId];
                }
            }

            foreach ($optional as $depId) {
                $depId = (string)$depId;
                $edges[] = ['source' => $id, 'target' => $depId, 'type' => 'optional'];
            }

            foreach ($conflictList as $conflictId) {
                $conflictId = (string)$conflictId;
                if (in_array($conflictId, $ids, true)) {
                    $conflicts[] = ['source' => $id, 'target' => $conflictId];
                }
            }
        }

        $cycles = $this->detectCycles($nodes);
        $incomingCount = [];
        foreach ($nodes as $id => $meta) {
            $incomingCount[$id] = 0;
        }
        foreach ($edges as $edge) {
            if (isset($incomingCount[$edge['target']])) {
                $incomingCount[$edge['target']]++;
            }
        }

        $dormant = [];
        foreach ($nodes as $id => $node) {
            if ($node['type'] === 'plugin' && $incomingCount[$id] === 0 && empty($node['required'])) {
                $dormant[] = $id;
            }
        }

        return [
            'total_plugins' => count($nodes),
            'nodes' => $nodes,
            'edges' => $edges,
            'cycles' => $cycles,
            'conflicts' => $conflicts,
            'missing_dependencies' => $missing,
            'dormant_plugins' => $dormant,
        ];
    }

    private function loadAllManifests(): array
    {
        $manifests = [];
        $searchDirs = [
            $this->rootDir . '/app/Modules',
            $this->rootDir . '/app/Plugins',
            $this->rootDir . '/extensions/platform',
            $this->rootDir . '/extensions/official',
            $this->rootDir . '/extensions/local',
            $this->rootDir . '/extensions/installed',
            $this->rootDir . '/themes',
        ];

        foreach ($searchDirs as $dir) {
            if (!is_dir($dir)) {
                continue;
            }
            $entries = scandir($dir) ?: [];
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }
                $path = $dir . '/' . $entry;
                if (!is_dir($path)) {
                    continue;
                }
                $manifestPath = $path . '/extension.json';
                if (!file_exists($manifestPath)) {
                    continue;
                }
                $content = (string)file_get_contents($manifestPath);
                $decoded = json_decode($content, true);
                if (is_array($decoded) && isset($decoded['id'])) {
                    $id = (string)$decoded['id'];
                    $decoded['_path'] = str_replace($this->rootDir . '/', '', $path);
                    $manifests[$id] = $decoded;
                }
            }
        }

        return $manifests;
    }

    private function detectCycles(array $nodes): array
    {
        $visited = [];
        $recStack = [];
        $cycles = [];

        foreach (array_keys($nodes) as $id) {
            $visited[$id] = false;
            $recStack[$id] = false;
        }

        foreach (array_keys($nodes) as $id) {
            if (!$visited[$id]) {
                $this->checkCycleDfs($id, $nodes, $visited, $recStack, [], $cycles);
            }
        }

        return $cycles;
    }

    private function checkCycleDfs(
        string $current,
        array $nodes,
        array &$visited,
        array &$recStack,
        array $path,
        array &$cycles
    ): void {
        $visited[$current] = true;
        $recStack[$current] = true;
        $path[] = $current;

        $neighbors = (array)($nodes[$current]['required'] ?? []);
        foreach ($neighbors as $neighbor) {
            $neighbor = (string)$neighbor;
            if (!isset($nodes[$neighbor])) {
                continue;
            }
            if (!$visited[$neighbor]) {
                $this->checkCycleDfs($neighbor, $nodes, $visited, $recStack, $path, $cycles);
            } elseif ($recStack[$neighbor]) {
                $pos = array_search($neighbor, $path, true);
                $offset = is_int($pos) ? $pos : 0;
                $cyclePath = array_slice($path, $offset);
                $cyclePath[] = $neighbor;
                $cycles[] = $cyclePath;
            }
        }

        $recStack[$current] = false;
    }
}
