<?php

declare(strict_types=1);

namespace App\Console\Commands\Extension;

use App\Adapters\Extension\ExtensionSourceFactory;
use App\Console\CommandInterface;
use App\Services\Extension\ExtensionSecurityPolicy;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;
use Framework\Engine\ExtensionAutoloader;
use Framework\Engine\ExtensionStateResolver;
use Framework\Engine\ManifestDiscoveryService;
use Framework\Engine\ManifestHydrator;
use Framework\Engine\ManifestValidator;

final class ExtensionDoctorCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'extension:doctor';
    }

    public function getDescription(): string
    {
        return 'Perform deep health check and dependency diagnosis on extensions';
    }

    public function execute(array $args): int
    {
        $out = '=== Extension Platform Doctor (v4) ===' . PHP_EOL . PHP_EOL;
        echo $out;

        $sources = (new ExtensionSourceFactory())->createSources();
        $discovery = new ManifestDiscoveryService($sources);
        $manifests = $discovery->discover();

        $autoloader = ExtensionAutoloader::getInstance();
        foreach ($manifests as $m) {
            $autoload = $m->getAutoload();
            if (isset($autoload['psr-4']) && is_array($autoload['psr-4'])) {
                foreach ($autoload['psr-4'] as $prefix => $path) {
                    $autoloader->addPsr4((string)$prefix, (string)$path, $m->getBasePath());
                }
            }
        }

        $allPassed = true;

        $out = '[1/5] Checking manifest integrity... ';
        echo $out;
        $validator = new ManifestValidator(null, true, true);
        $hydrator = new ManifestHydrator();
        $manifestErrors = [];
        $ids = [];

        foreach ($manifests as $manifest) {
            $id = $manifest->getId();
            $ids[$id] = $manifest;
            $basePath = $manifest->getBasePath();
            $file = rtrim($basePath, '/\\') . DIRECTORY_SEPARATOR . 'extension.json';

            if (!file_exists($file)) {
                $manifestErrors[] = sprintf('[%s] File not found: %s', $id, $file);
                continue;
            }

            $raw = json_decode((string)file_get_contents($file), true);
            if (!is_array($raw)) {
                $manifestErrors[] = sprintf('[%s] Invalid JSON', $id);
                continue;
            }

            try {
                ManifestValidator::validateRawManifest($raw);
                $hydrated = $hydrator->hydrate($raw, $basePath);
                $validator->validate($hydrated);
            } catch (\Throwable $e) {
                $manifestErrors[] = sprintf('[%s] %s', $id, $e->getMessage());
            }
        }

        if (empty($manifestErrors)) {
            echo sprintf('OK (%d manifests valid)%s', count($manifests), PHP_EOL);
        } else {
            echo sprintf('FAIL (%d issues)%s', count($manifestErrors), PHP_EOL);
            foreach ($manifestErrors as $err) {
                echo '      - ' . $err . PHP_EOL;
            }
            $allPassed = false;
        }

        $out = '[2/5] Checking dependency graph... ';
        echo $out;
        $depErrors = [];
        foreach ($manifests as $manifest) {
            $id = $manifest->getId();
            $deps = $manifest->getDependencies();
            $required = is_array($deps) ? ($deps['required'] ?? []) : (method_exists($deps, 'getRequired') ? $deps->getRequired() : []);
            foreach ($required as $req) {
                if (!isset($ids[$req])) {
                    $depErrors[] = sprintf('[%s] Missing required dependency [%s]', $id, $req);
                }
            }
            $conflicts = is_array($deps) ? ($deps['conflicts'] ?? []) : (method_exists($deps, 'getConflicts') ? $deps->getConflicts() : []);
            foreach ($conflicts as $conf) {
                if (isset($ids[$conf])) {
                    $depErrors[] = sprintf('[%s] Conflict detected with present extension [%s]', $id, $conf);
                }
            }
        }

        if (empty($depErrors)) {
            $out = 'OK (no missing or conflicting dependencies)' . PHP_EOL;
            echo $out;
        } else {
            echo sprintf('FAIL (%d issues)%s', count($depErrors), PHP_EOL);
            foreach ($depErrors as $err) {
                echo '      - ' . $err . PHP_EOL;
            }
            $allPassed = false;
        }

        $out = '[3/5] Checking security policy & trust... ';
        echo $out;
        $securityPolicy = ExtensionSecurityPolicy::fromConfig();
        $allowUnsigned = $securityPolicy->allowsUnsigned();
        echo sprintf('OK (allow_unsigned=%s)%s', $allowUnsigned ? 'true [WARNING]' : 'false [STRICT]', PHP_EOL);

        $out = '[4/5] Checking state store consistency... ';
        echo $out;
        $container = \App\Core\Container::getInstance();
        $stateErrors = [];
        if ($container->has(ExtensionStateRepositoryInterface::class)) {
            $stateRepo = $container->get(ExtensionStateRepositoryInterface::class);
            try {
                $snapshot = $stateRepo->read(ExtensionScope::global());
                $stateMap = $snapshot->getOverrides();
                foreach (array_keys($stateMap) as $stateId) {
                    if (!isset($ids[$stateId])) {
                        $stateErrors[] = sprintf('Orphan state found for unknown extension [%s]', $stateId);
                    }
                }
            } catch (\Throwable $e) {
                $stateErrors[] = 'Failed to read state: ' . $e->getMessage();
            }
        }

        if (empty($stateErrors)) {
            $out = 'OK (state store aligned with catalog)' . PHP_EOL;
            echo $out;
        } else {
            echo sprintf('WARN (%d issues)%s', count($stateErrors), PHP_EOL);
            foreach ($stateErrors as $err) {
                echo '      - ' . $err . PHP_EOL;
            }
        }

        echo PHP_EOL;
        if ($allPassed) {
            $out = 'Doctor diagnosis: All checks PASSED. Platform is healthy.' . PHP_EOL;
            echo $out;
            return 0;
        }

        $out = 'Doctor diagnosis: Issues detected. Please resolve errors listed above.' . PHP_EOL;
        echo $out;
        return 1;
    }
}
