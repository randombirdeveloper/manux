<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

$rootDir = dirname(__DIR__, 2);
$baselineDir = $rootDir . '/storage/framework/baseline';
if (!is_dir($baselineDir)) {
    mkdir($baselineDir, 0777, true);
}

$startTime = microtime(true);
$startMemory = memory_get_usage();

$providersFile = $rootDir . '/config/providers.php';
$providers = file_exists($providersFile) ? require $providersFile : [];

$routesFile = $rootDir . '/routes.manifest.json';
$routes = file_exists($routesFile) ? json_decode((string)file_get_contents($routesFile), true) : [];

$modulesDir = $rootDir . '/app/Modules';
$pluginsDir = $rootDir . '/app/Plugins';

$discoveredManifests = [];
foreach ([$modulesDir, $pluginsDir] as $scanDir) {
    if (!is_dir($scanDir)) {
        continue;
    }
    $items = scandir($scanDir) ?: [];
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $manifestPath = $scanDir . '/' . $item . '/extension.json';
        if (file_exists($manifestPath)) {
            $content = json_decode((string)file_get_contents($manifestPath), true);
            if (is_array($content) && isset($content['id'])) {
                $discoveredManifests[$content['id']] = [
                    'id' => $content['id'],
                    'type' => $content['type'] ?? 'unknown',
                    'provider' => $content['provider'] ?? '',
                    'dependencies' => $content['dependencies'] ?? [],
                    'resources' => $content['resources'] ?? [],
                ];
            }
        }
    }
}

$endTime = microtime(true);
$endMemory = memory_get_usage();

$baseline = [
    'timestamp' => date('c'),
    'providers_count' => count($providers),
    'providers' => $providers,
    'manifests_count' => count($discoveredManifests),
    'manifests' => $discoveredManifests,
    'routes_count' => is_array($routes) ? count($routes) : 0,
    'duration_ms' => round(($endTime - $startTime) * 1000, 2),
    'peak_memory_bytes' => memory_get_peak_usage(),
];

file_put_contents(
    $baselineDir . '/system_baseline.json',
    json_encode($baseline, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
);

echo "Baseline snapshot successfully captured: " . count($discoveredManifests) . " manifests, " . count($providers) . " providers.\n";
