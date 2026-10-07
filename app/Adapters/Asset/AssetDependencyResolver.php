<?php

declare(strict_types=1);

namespace App\Adapters\Asset;

use RuntimeException;

final class AssetDependencyResolver
{
    public function resolve(array $assets): array
    {
        $byHandle = [];
        foreach ($assets as $asset) {
            $handle = (string)($asset['handle'] ?? '');
            if ($handle !== '') {
                $byHandle[$handle] = $asset;
            }
        }

        $resolved = [];
        $visiting = [];
        $visited = [];

        foreach (array_keys($byHandle) as $handle) {
            $this->depthFirstSearch($handle, $byHandle, $resolved, $visiting, $visited);
        }

        return $resolved;
    }

    private function depthFirstSearch(
        string $handle,
        array $byHandle,
        array &$resolved,
        array &$visiting,
        array &$visited
    ): void {
        if (isset($visited[$handle])) {
            return;
        }

        if (isset($visiting[$handle])) {
            throw new RuntimeException("Circular asset dependency detected for handle: {$handle}");
        }

        $visiting[$handle] = true;

        $asset = $byHandle[$handle] ?? null;
        if ($asset !== null) {
            $deps = (array)($asset['dependencies'] ?? []);
            foreach ($deps as $dep) {
                if (isset($byHandle[$dep])) {
                    $this->depthFirstSearch($dep, $byHandle, $resolved, $visiting, $visited);
                }
            }
            $resolved[] = $asset;
        }

        unset($visiting[$handle]);
        $visited[$handle] = true;
    }
}
