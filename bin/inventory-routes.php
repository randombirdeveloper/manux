<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$manifestPath = $root . '/routes.manifest.json';

if (!file_exists($manifestPath)) {
    echo json_encode([
        'status' => 'error',
        'error' => 'manifest_not_found',
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
    exit(1);
}

$manifestData = json_decode((string)file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
$routes = (array)($manifestData['routes'] ?? []);

$summary = [
    'total' => count($routes),
    'web' => 0,
    'api' => 0,
    'authenticated' => 0,
    'with_permission' => 0,
    'plugin_routes' => 0,
    'with_spec' => 0,
];

foreach ($routes as $route) {
    $scope = (string)($route['scope'] ?? 'web');
    if ($scope === 'api') {
        $summary['api']++;
    } else {
        $summary['web']++;
    }

    if (!empty($route['authenticated'])) {
        $summary['authenticated']++;
    }

    if (!empty($route['permission'])) {
        $summary['with_permission']++;
    }

    if (!empty($route['plugin'])) {
        $summary['plugin_routes']++;
    }

    if (!empty($route['spec'])) {
        $summary['with_spec']++;
    }
}

$output = [
    'status' => 'success',
    'version' => (string)($manifestData['version'] ?? '1.0.0'),
    'generated_at' => (string)($manifestData['generated_at'] ?? date('c')),
    'summary' => $summary,
    'routes' => $routes,
];

echo json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
