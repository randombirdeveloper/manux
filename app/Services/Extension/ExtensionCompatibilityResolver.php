<?php

declare(strict_types=1);

namespace App\Services\Extension;

use App\Application\Contracts\Extension\ExtensionCompatibilityResolverInterface;
use App\Domain\Extension\ValueObjects\CompatibilityReport;
use App\Domain\Extension\ValueObjects\CapabilityDiff;
use InvalidArgumentException;

final class ExtensionCompatibilityResolver implements ExtensionCompatibilityResolverInterface
{
    private const SUPPORTED_CONTRACT_VERSION = '4.0';
    private const CURRENT_CORE_VERSION = '3.0.0';

    public function evaluateCompatibility(array $manifestData, array $installedExtensions = []): CompatibilityReport
    {
        $warnings = [];
        $missing = [];
        $conflicts = [];

        $contractVersion = (string)($manifestData['contractVersion'] ?? 'missing');
        $isContractOk = $contractVersion === self::SUPPORTED_CONTRACT_VERSION;
        if (!$isContractOk) {
            $warnings[] = "Extension contract version {$contractVersion} is not compatible with framework contract " . self::SUPPORTED_CONTRACT_VERSION;
        }

        $minPhp = (string)($manifestData['requires']['php'] ?? '>=8.3');
        $isPhpOk = $this->meetsMinimum(PHP_VERSION, $minPhp);
        if (!$isPhpOk) {
            $warnings[] = "PHP version " . PHP_VERSION . " does not meet extension requirement {$minPhp}";
        }

        $minCore = (string)($manifestData['requires']['framework'] ?? '>=3.0.0');
        $isCoreOk = $this->meetsMinimum(self::CURRENT_CORE_VERSION, $minCore);
        if (!$isCoreOk) {
            $warnings[] = "Framework core version " . self::CURRENT_CORE_VERSION . " does not meet extension requirement {$minCore}";
        }

        $required = (array)($manifestData['dependencies']['required'] ?? []);
        foreach ($required as $req) {
            $reqId = is_array($req) ? (string)($req['id'] ?? '') : (string)$req;
            if ($reqId !== '' && !isset($installedExtensions[$reqId])) {
                $missing[] = $reqId;
            }
        }

        $conflictList = (array)($manifestData['dependencies']['conflicts'] ?? []);
        foreach ($conflictList as $conf) {
            $confId = is_array($conf) ? (string)($conf['id'] ?? '') : (string)$conf;
            if ($confId !== '' && isset($installedExtensions[$confId])) {
                $conflicts[] = $confId;
            }
        }

        $isCompatible = $isContractOk && $isPhpOk && $isCoreOk && empty($missing) && empty($conflicts);

        return new CompatibilityReport(
            isCompatible: $isCompatible,
            coreVersion: self::CURRENT_CORE_VERSION,
            phpVersion: PHP_VERSION,
            contractVersion: $contractVersion,
            missingDependencies: $missing,
            conflicts: $conflicts,
            warnings: $warnings
        );
    }

    public function calculateCapabilityDiff(?array $oldManifest, array $newManifest): CapabilityDiff
    {
        $oldCaps = is_array($oldManifest) ? (array)($oldManifest['capabilities'] ?? []) : [];
        $newCaps = (array)($newManifest['capabilities'] ?? []);

        $added = array_values(array_diff($newCaps, $oldCaps));
        $removed = array_values(array_diff($oldCaps, $newCaps));
        $unchanged = array_values(array_intersect($oldCaps, $newCaps));

        $highRiskCaps = ['filesystem', 'database_raw', 'shell_exec', 'network_raw'];
        $hasEscalations = !empty(array_intersect($added, $highRiskCaps));

        return new CapabilityDiff(
            addedCapabilities: $added,
            removedCapabilities: $removed,
            unchangedCapabilities: $unchanged,
            hasEscalations: $hasEscalations
        );
    }

    private function meetsMinimum(string $actualVersion, string $constraint): bool
    {
        $minimum = ltrim(trim($constraint), '^~>=< ');
        return $minimum === '' || version_compare($actualVersion, $minimum, '>=');
    }

    public function resolveDependencyOrder(array $extensionsToInstall): array
    {
        $nodes = [];
        $graph = [];
        $inDegree = [];

        foreach ($extensionsToInstall as $ext) {
            $id = is_array($ext) ? (string)($ext['id'] ?? '') : (string)$ext;
            if ($id === '') {
                continue;
            }
            $nodes[$id] = $ext;
            $graph[$id] = [];
            $inDegree[$id] = 0;
        }

        foreach ($nodes as $id => $ext) {
            $reqs = is_array($ext) ? (array)($ext['dependencies']['required'] ?? []) : [];
            foreach ($reqs as $req) {
                $reqId = is_array($req) ? (string)($req['id'] ?? '') : (string)$req;
                if (isset($nodes[$reqId])) {
                    $graph[$reqId][] = $id;
                    $inDegree[$id]++;
                }
            }
        }

        $queue = [];
        foreach ($inDegree as $id => $deg) {
            if ($deg === 0) {
                $queue[] = $id;
            }
        }

        $ordered = [];
        while (!empty($queue)) {
            $current = array_shift($queue);
            $ordered[] = $nodes[$current];

            foreach ($graph[$current] as $neighbor) {
                $inDegree[$neighbor]--;
                if ($inDegree[$neighbor] === 0) {
                    $queue[] = $neighbor;
                }
            }
        }

        if (count($ordered) !== count($nodes)) {
            throw new InvalidArgumentException('Cyclic dependency detected in extension installation order');
        }

        return $ordered;
    }
}
