<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\ExtensionManifest;
use RuntimeException;

final class ExtensionDependencyGuard
{
    private const DEFAULT_FRAMEWORK_VERSION = '4.0.0';

    public function assertCanInstall(
        ExtensionManifest $manifest,
        array $discoveredManifests = [],
        string $frameworkVersion = self::DEFAULT_FRAMEWORK_VERSION
    ): void {
        $requires = $manifest->getRequires();
        $requiredFramework = isset($requires['framework']) && is_string($requires['framework'])
            ? $requires['framework']
            : '';

        if ($requiredFramework !== '' && !$this->satisfiesConstraint($frameworkVersion, $requiredFramework)) {
            throw new RuntimeException(
                sprintf(
                    'Extension %s requires framework version %s, current is %s',
                    $manifest->getId(),
                    $requiredFramework,
                    $frameworkVersion
                )
            );
        }

        $requiredPhp = isset($requires['php']) && is_string($requires['php'])
            ? $requires['php']
            : '';

        if ($requiredPhp !== '' && !$this->satisfiesConstraint(PHP_VERSION, $requiredPhp)) {
            throw new RuntimeException(
                sprintf(
                    'Extension %s requires PHP version %s, current is %s',
                    $manifest->getId(),
                    $requiredPhp,
                    PHP_VERSION
                )
            );
        }

        if (!empty($discoveredManifests)) {
            $manifestMap = $this->normalizeManifestMap($discoveredManifests);
            foreach ($this->extractRequiredDependencyMap($manifest) as $reqId => $constraint) {
                if (!isset($manifestMap[$reqId])) {
                    throw new RuntimeException(
                        sprintf('Missing required dependency: %s required by %s', $reqId, $manifest->getId())
                    );
                }
                if ($constraint !== '' && !$this->satisfiesConstraint($manifestMap[$reqId]->getVersion(), $constraint)) {
                    throw new RuntimeException(
                        sprintf(
                            'Incompatible dependency version for %s required by %s: requires %s, found %s',
                            $reqId,
                            $manifest->getId(),
                            $constraint,
                            $manifestMap[$reqId]->getVersion()
                        )
                    );
                }
            }
        }
    }

    public function assertCanAttach(
        ExtensionManifest $manifest,
        array $activeIds,
        array $discoveredManifests = []
    ): void {
        $manifestMap = $this->normalizeManifestMap($discoveredManifests);
        $effectiveActive = $activeIds;

        foreach ($manifestMap as $id => $candidate) {
            if ($candidate->getActivationMode() === 'always' && !in_array($id, $effectiveActive, true)) {
                $effectiveActive[] = $id;
            }
        }

        foreach ($manifest->getConflicts() as $conflict) {
            $conflictId = is_array($conflict) ? (string)($conflict['id'] ?? '') : (string)$conflict;
            if ($conflictId !== '' && in_array($conflictId, $effectiveActive, true)) {
                throw new RuntimeException(
                    sprintf('Conflicting extensions cannot be active simultaneously: %s conflicts with %s', $manifest->getId(), $conflictId)
                );
            }
        }

        foreach ($this->extractRequiredDependencyMap($manifest) as $reqId => $constraint) {
            if (!in_array($reqId, $effectiveActive, true)) {
                throw new RuntimeException(
                    sprintf('Missing required dependency: %s required by %s', $reqId, $manifest->getId())
                );
            }
            if ($constraint !== '' && isset($manifestMap[$reqId])) {
                if (!$this->satisfiesConstraint($manifestMap[$reqId]->getVersion(), $constraint)) {
                    throw new RuntimeException(
                        sprintf(
                            'Incompatible dependency version for %s required by %s: requires %s, found %s',
                            $reqId,
                            $manifest->getId(),
                            $constraint,
                            $manifestMap[$reqId]->getVersion()
                        )
                    );
                }
            }
        }
    }

    public function assertNoAttachedDependents(
        string $extensionId,
        array $activeManifests,
        array $alsoDetaching = []
    ): void {
        $dependents = [];
        foreach ($activeManifests as $manifest) {
            if (!$manifest instanceof ExtensionManifest) {
                continue;
            }
            $id = $manifest->getId();
            if ($id === $extensionId || in_array($id, $alsoDetaching, true)) {
                continue;
            }
            $requiredMap = $this->extractRequiredDependencyMap($manifest);
            if (isset($requiredMap[$extensionId])) {
                $dependents[] = $id;
            }
        }

        if (!empty($dependents)) {
            throw new RuntimeException(
                'Cannot deactivate extension because active extensions depend on it: ' . implode(', ', $dependents)
            );
        }
    }

    public function satisfiesConstraint(string $actualVersion, string $constraint): bool
    {
        $constraint = trim($constraint);
        if ($constraint === '' || $constraint === '*') {
            return true;
        }

        $actual = ltrim(trim($actualVersion), 'vV');

        if (str_starts_with($constraint, '^')) {
            $min = ltrim(substr($constraint, 1), 'vV ');
            if ($min === '') {
                return true;
            }
            $parts = explode('.', $min);
            $major = (int)($parts[0] ?? 0);
            $nextMajor = ($major + 1) . '.0.0';
            return version_compare($actual, $min, '>=') && version_compare($actual, $nextMajor, '<');
        }

        if (str_starts_with($constraint, '~')) {
            $min = ltrim(substr($constraint, 1), 'vV ');
            if ($min === '') {
                return true;
            }
            $parts = explode('.', $min);
            $major = (int)($parts[0] ?? 0);
            $minor = (int)($parts[1] ?? 0);
            $nextMinor = $major . '.' . ($minor + 1) . '.0';
            return version_compare($actual, $min, '>=') && version_compare($actual, $nextMinor, '<');
        }

        foreach (['>=', '<=', '!=', '>', '<', '='] as $op) {
            if (str_starts_with($constraint, $op)) {
                $target = ltrim(substr($constraint, strlen($op)), 'vV ');
                return $target === '' || version_compare($actual, $target, $op);
            }
        }

        $target = ltrim($constraint, 'vV ');
        return $target === '' || version_compare($actual, $target, '>=');
    }

    private function extractRequiredDependencyMap(ExtensionManifest $manifest): array
    {
        $result = [];
        foreach ($manifest->getRequiredDependencies() as $key => $value) {
            if (is_int($key) && is_string($value) && $value !== '') {
                $result[$value] = '';
            } elseif (is_string($key) && $key !== '' && is_string($value)) {
                $result[$key] = $value;
            } elseif (is_array($value) && isset($value['id']) && is_string($value['id']) && $value['id'] !== '') {
                $result[$value['id']] = isset($value['version']) && is_string($value['version']) ? $value['version'] : '';
            }
        }
        return $result;
    }

    private function normalizeManifestMap(array $manifests): array
    {
        $map = [];
        foreach ($manifests as $key => $manifest) {
            if ($manifest instanceof ExtensionManifest) {
                $map[$manifest->getId()] = $manifest;
            }
        }
        return $map;
    }
}
