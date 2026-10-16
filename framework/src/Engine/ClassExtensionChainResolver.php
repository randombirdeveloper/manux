<?php

declare(strict_types=1);

namespace Framework\Engine;

use InvalidArgumentException;

final class ClassExtensionChainResolver
{
    private array $chains = [];

    public function extend(
        string $baseClass,
        string|callable $extensionClassOrFactory,
        int $priority = 10,
        string $extensionId = ''
    ): void {
        if ($baseClass === '') {
            throw new InvalidArgumentException('Base class name cannot be empty.');
        }

        $this->chains[$baseClass][] = [
            'extension_id' => $extensionId,
            'target' => $extensionClassOrFactory,
            'priority' => $priority,
        ];
    }

    public function registerFromManifest(string $extensionId, array $classExtensions): void
    {
        foreach ($classExtensions as $baseClass => $def) {
            if (is_string($def) && $def !== '') {
                $this->extend((string)$baseClass, $def, 10, $extensionId);
            } elseif (is_array($def) && !empty($def['class'])) {
                $this->extend(
                    (string)($def['base'] ?? $baseClass),
                    (string)$def['class'],
                    (int)($def['priority'] ?? 10),
                    $extensionId
                );
            }
        }
    }

    public function resolve(string $baseClass, object $rootInstance, array $disabledExtensionIds = []): object
    {
        $entries = $this->chains[$baseClass] ?? [];
        if (empty($entries)) {
            return $rootInstance;
        }

        usort($entries, static function (array $a, array $b): int {
            $cmp = ((int)$a['priority']) <=> ((int)$b['priority']);
            if ($cmp !== 0) {
                return $cmp;
            }
            return strcmp((string)$a['extension_id'], (string)$b['extension_id']);
        });

        $current = $rootInstance;
        foreach ($entries as $entry) {
            $extId = (string)$entry['extension_id'];
            if ($extId !== '' && in_array($extId, $disabledExtensionIds, true)) {
                continue;
            }

            $target = $entry['target'];
            if (is_callable($target)) {
                $decorated = $target($current);
                if (is_object($decorated)) {
                    $current = $decorated;
                }
            } elseif (is_string($target) && class_exists($target)) {
                $current = new $target($current);
            }
        }

        return $current;
    }

    public function getChainFor(string $baseClass): array
    {
        return $this->chains[$baseClass] ?? [];
    }

    public function getChainMetadata(?string $baseClass = null): array
    {
        $targets = $baseClass !== null ? [$baseClass => ($this->chains[$baseClass] ?? [])] : $this->chains;
        $metadata = [];

        foreach ($targets as $cls => $entries) {
            usort($entries, static function (array $a, array $b): int {
                $cmp = ((int)$a['priority']) <=> ((int)$b['priority']);
                return $cmp !== 0 ? $cmp : strcmp((string)$a['extension_id'], (string)$b['extension_id']);
            });

            $chainInfo = [];
            foreach ($entries as $order => $entry) {
                $target = $entry['target'];
                $chainInfo[] = [
                    'execution_order' => $order + 1,
                    'extension_id' => (string)$entry['extension_id'],
                    'priority' => (int)$entry['priority'],
                    'target_type' => is_string($target) ? 'class' : 'callable',
                    'target_class' => is_string($target) ? $target : null,
                ];
            }
            $metadata[$cls] = $chainInfo;
        }

        return $baseClass !== null ? ($metadata[$baseClass] ?? []) : $metadata;
    }
}
