<?php

declare(strict_types=1);

namespace App\Application\Contracts\Extension;

use App\Domain\Extension\ValueObjects\CompatibilityReport;
use App\Domain\Extension\ValueObjects\CapabilityDiff;

interface ExtensionCompatibilityResolverInterface
{
    public function evaluateCompatibility(array $manifestData, array $installedExtensions = []): CompatibilityReport;

    public function calculateCapabilityDiff(?array $oldManifest, array $newManifest): CapabilityDiff;

    public function resolveDependencyOrder(array $extensionsToInstall): array;
}
