<?php

declare(strict_types=1);

namespace App\Console\Commands\Extension;

use App\Adapters\Extension\ExtensionSourceFactory;
use App\Console\CommandInterface;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;
use Framework\Engine\ExtensionAutoloader;
use Framework\Engine\ExtensionStateResolver;
use Framework\Engine\ManifestDiscoveryService;

final class ExtensionToggleCommand implements CommandInterface
{
    public const ACTION_ENABLE = 'enable';
    public const ACTION_DISABLE = 'disable';

    public function __construct(
        private readonly string $action
    ) {
    }

    public function getName(): string
    {
        return $this->action === self::ACTION_ENABLE ? 'extension:enable' : 'extension:disable';
    }

    public function getDescription(): string
    {
        return $this->action === self::ACTION_ENABLE
            ? 'Enable an extension with dependency check'
            : 'Disable an extension with dependent safety check';
    }

    public function execute(array $args): int
    {
        $targetId = null;
        foreach ($args as $arg) {
            $arg = trim((string)$arg);
            if ($arg !== '' && !str_starts_with($arg, '-')) {
                $targetId = $arg;
                break;
            }
        }

        if ($targetId === null) {
            echo sprintf('Error: Extension ID is required. Usage: php console %s <id>%s', $this->getName(), PHP_EOL);
            return 1;
        }

        $sources = (new ExtensionSourceFactory())->createSources();
        $discovery = new ManifestDiscoveryService($sources);
        $manifests = $discovery->discover();

        $targetManifest = null;
        $manifestMap = [];
        foreach ($manifests as $m) {
            $manifestMap[$m->getId()] = $m;
            if ($m->getId() === $targetId) {
                $targetManifest = $m;
            }
        }

        if ($targetManifest === null) {
            echo sprintf('Error: Extension [%s] not found in catalog.%s', $targetId, PHP_EOL);
            return 1;
        }

        if (!$targetManifest->isMutable()) {
            echo sprintf('Error: Extension [%s] has immutable activation mode [%s] and cannot be toggled.%s', $targetId, $targetManifest->getActivationMode(), PHP_EOL);
            return 1;
        }

        $container = \App\Core\Container::getInstance();
        if (!$container->has(ExtensionStateRepositoryInterface::class)) {
            $out = 'Error: ExtensionStateRepositoryInterface service is not bound.' . PHP_EOL;
            echo $out;
            return 1;
        }

        $stateRepo = $container->get(ExtensionStateRepositoryInterface::class);
        $resolver = new ExtensionStateResolver($stateRepo);
        $scope = ExtensionScope::global();
        $snapshot = $resolver->resolve($manifests, $scope);
        $activeIds = $snapshot->getActiveIds();

        $targetDeps = is_array($targetManifest->getDependencies()) ? $targetManifest->getDependencies() : [];
        $targetRequired = $targetDeps['required'] ?? [];
        $targetConflicts = $targetDeps['conflicts'] ?? [];

        $currentSnapshot = $stateRepo->read($scope);
        $overrides = $currentSnapshot->getOverrides();
        $revision = $currentSnapshot->getRevision();

        if ($this->action === self::ACTION_ENABLE) {
            foreach ($targetRequired as $reqId) {
                if (!isset($manifestMap[$reqId])) {
                    echo sprintf('Error: Cannot enable [%s]. Required dependency [%s] is not installed.%s', $targetId, $reqId, PHP_EOL);
                    return 1;
                }
                if (!in_array($reqId, $activeIds, true)) {
                    echo sprintf('Notice: Auto-enabling dependency [%s] for [%s].%s', $reqId, $targetId, PHP_EOL);
                    $overrides[$reqId] = true;
                }
            }

            foreach ($targetConflicts as $conflictId) {
                if (in_array($conflictId, $activeIds, true)) {
                    echo sprintf('Error: Cannot enable [%s]. It conflicts with active extension [%s].%s', $targetId, $conflictId, PHP_EOL);
                    return 1;
                }
            }

            $overrides[$targetId] = true;
            $stateRepo->commit($scope, $revision, $overrides);
            echo sprintf('Extension [%s] ENABLED successfully.%s', $targetId, PHP_EOL);
        } else {
            foreach ($activeIds as $activeId) {
                if ($activeId === $targetId) {
                    continue;
                }
                $activeManifest = $manifestMap[$activeId] ?? null;
                $activeDeps = $activeManifest !== null && is_array($activeManifest->getDependencies()) ? $activeManifest->getDependencies() : [];
                $activeRequired = $activeDeps['required'] ?? [];
                if (in_array($targetId, $activeRequired, true)) {
                    echo sprintf('Error: Cannot disable [%s]. Active extension [%s] depends on it.%s', $targetId, $activeId, PHP_EOL);
                    return 1;
                }
            }

            $overrides[$targetId] = false;
            $stateRepo->commit($scope, $revision, $overrides);
            echo sprintf('Extension [%s] DISABLED successfully.%s', $targetId, PHP_EOL);
        }

        ExtensionAutoloader::getInstance()->clearCache();
        return 0;
    }
}
