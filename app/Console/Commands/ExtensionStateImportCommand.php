<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Core\Container;
use App\Core\Path;
use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;
use Framework\Engine\ExtensionCatalog;
use Framework\Engine\ManifestDiscoveryService;

final class ExtensionStateImportCommand implements CommandInterface
{
    private ExtensionStateRepositoryInterface $stateRepository;
    private ManifestDiscoveryService $discoveryService;

    public function __construct(
        ExtensionStateRepositoryInterface $stateRepository,
        ManifestDiscoveryService $discoveryService
    ) {
        $this->stateRepository = $stateRepository;
        $this->discoveryService = $discoveryService;
    }

    public function getName(): string
    {
        return 'extension:state-import';
    }

    public function getDescription(): string
    {
        return 'Import legacy extension state JSON into database state repository.';
    }

    public function execute(array $args): int
    {
        $from = $args['from'] ?? Path::storage('framework/extension_state.json');
        $scopeKey = $args['scope'] ?? 'global';
        $dryRun = isset($args['dry-run']) || in_array('--dry-run', $args, true);

        if (!is_file($from)) {
            fwrite(STDERR, "State source file not found: {$from}\n");
            return 1;
        }

        $raw = file_get_contents($from);
        if ($raw === false) {
            fwrite(STDERR, "Failed to read state file: {$from}\n");
            return 1;
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            fwrite(STDERR, "Invalid JSON in state file: {$from}\n");
            return 1;
        }

        $catalog = $this->discoveryService->buildCatalog();
        $scope = new ExtensionScope($scopeKey);
        $currentSnapshot = $this->stateRepository->read($scope);

        $overrides = [];
        $skippedUnknown = [];
        $skippedAlways = [];

        $activeList = $data['active'] ?? $data['active_extensions'] ?? $data;
        if (is_array($activeList)) {
            $isAssoc = array_keys($activeList) !== range(0, count($activeList) - 1);
            if ($isAssoc) {
                foreach ($activeList as $id => $enabled) {
                    $idStr = (string)$id;
                    $manifest = $catalog->get($idStr);
                    if ($manifest === null) {
                        $skippedUnknown[] = $idStr;
                        continue;
                    }
                    if ($manifest->getActivationMode() === 'always') {
                        $skippedAlways[] = $idStr;
                        continue;
                    }
                    $overrides[$idStr] = (bool)$enabled;
                }
            } else {
                foreach ($activeList as $idStr) {
                    $id = (string)$idStr;
                    $manifest = $catalog->get($id);
                    if ($manifest === null) {
                        $skippedUnknown[] = $id;
                        continue;
                    }
                    if ($manifest->getActivationMode() === 'always') {
                        $skippedAlways[] = $id;
                        continue;
                    }
                    $overrides[$id] = true;
                }
            }
        }

        if ($dryRun) {
            fwrite(STDOUT, "Dry run completed for scope: {$scopeKey}\n");
            fwrite(STDOUT, "Overrides to commit: " . count($overrides) . "\n");
            if (!empty($skippedUnknown)) {
                fwrite(STDOUT, "Skipped unknown extensions: " . implode(', ', $skippedUnknown) . "\n");
            }
            if (!empty($skippedAlways)) {
                fwrite(STDOUT, "Skipped always extensions: " . implode(', ', $skippedAlways) . "\n");
            }
            return 0;
        }

        $existingOverrides = $currentSnapshot->getOverrides();
        $hasChanges = false;
        foreach ($overrides as $k => $v) {
            if (!array_key_exists($k, $existingOverrides) || $existingOverrides[$k] !== $v) {
                $hasChanges = true;
                break;
            }
        }

        if (!$hasChanges && count($overrides) === count($existingOverrides)) {
            fwrite(STDOUT, "No changes detected. State is already up to date for scope: {$scopeKey}\n");
            return 0;
        }

        $newSnapshot = $this->stateRepository->commit(
            $scope,
            $currentSnapshot->getRevision(),
            $overrides
        );

        fwrite(STDOUT, "Successfully imported " . count($overrides) . " extension state overrides.\n");
        fwrite(STDOUT, "New state revision: " . $newSnapshot->getRevision() . "\n");

        return 0;
    }
}
