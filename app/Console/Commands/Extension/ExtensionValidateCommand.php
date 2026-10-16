<?php

declare(strict_types=1);

namespace App\Console\Commands\Extension;

use App\Adapters\Extension\ExtensionSourceFactory;
use App\Console\CommandInterface;
use Framework\Engine\ExtensionAutoloader;
use Framework\Engine\ManifestDiscoveryService;
use Framework\Engine\ManifestHydrator;
use Framework\Engine\ManifestValidator;

final class ExtensionValidateCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'extension:validate';
    }

    public function getDescription(): string
    {
        return 'Validate extension manifests against v4 contract and check file integrity';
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

        $validator = new ManifestValidator(null, true, true);
        $hydrator = new ManifestHydrator();
        $errors = [];
        $validatedCount = 0;

        foreach ($manifests as $manifest) {
            if ($targetId !== null && $manifest->getId() !== $targetId) {
                continue;
            }

            $validatedCount++;
            $id = $manifest->getId();
            $basePath = $manifest->getBasePath();
            $manifestFile = rtrim($basePath, '/\\') . DIRECTORY_SEPARATOR . 'extension.json';

            if (!file_exists($manifestFile)) {
                $errors[] = sprintf('[%s] extension.json not found on disk at %s', $id, $manifestFile);
                continue;
            }

            $raw = json_decode((string)file_get_contents($manifestFile), true);
            if (!is_array($raw)) {
                $errors[] = sprintf('[%s] Invalid JSON in extension.json', $id);
                continue;
            }

            try {
                ManifestValidator::validateRawManifest($raw);
            } catch (\Throwable $e) {
                $errors[] = sprintf('[%s] Raw validation error: %s', $id, $e->getMessage());
            }

            try {
                $hydrated = $hydrator->hydrate($raw, $basePath);
                $validator->validate($hydrated);
            } catch (\Throwable $e) {
                $errors[] = sprintf('[%s] %s', $id, $e->getMessage());
            }
        }

        if ($targetId !== null && $validatedCount === 0) {
            echo sprintf('Error: Extension [%s] not found in catalog.%s', $targetId, PHP_EOL);
            return 1;
        }

        if (!empty($errors)) {
            echo sprintf('Validation FAILED (%d error(s) in %d extension(s)):%s', count($errors), $validatedCount, PHP_EOL);
            foreach ($errors as $err) {
                echo '  - ' . $err . PHP_EOL;
            }
            return 1;
        }

        echo sprintf('Validation SUCCESS: %d extension(s) valid against contract 4.0.%s', $validatedCount, PHP_EOL);
        return 0;
    }
}
