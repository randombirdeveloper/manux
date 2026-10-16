<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$sources = [
    'modules' => $root . '/app/Modules',
    'internal_plugins' => $root . '/app/Plugins',
    'platform' => $root . '/extensions/platform',
    'official' => $root . '/extensions/official',
    'local' => $root . '/extensions/local',
    'installed' => $root . '/extensions/installed',
    'themes' => $root . '/themes',
];

$inventory = [
    'modules' => [],
    'plugins' => [],
];

foreach ($sources as $sourceKey => $sourceDir) {
    if (!is_dir($sourceDir)) {
        continue;
    }

    $entries = scandir($sourceDir) ?: [];
    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..' || !is_dir($sourceDir . '/' . $entry)) {
            continue;
        }

        $packageDir = $sourceDir . '/' . $entry;
        $manifestPath = $packageDir . '/extension.json';
        $manifest = file_exists($manifestPath)
            ? json_decode((string)file_get_contents($manifestPath), true)
            : null;

        $id = is_array($manifest) && isset($manifest['id']) ? (string)$manifest['id'] : $entry;
        $type = is_array($manifest) && isset($manifest['type']) ? (string)$manifest['type'] : ($sourceKey === 'modules' ? 'module' : 'plugin');
        $version = is_array($manifest) && isset($manifest['version']) ? (string)$manifest['version'] : '1.0.0';
        $capabilities = is_array($manifest) && isset($manifest['capabilities']) ? (array)$manifest['capabilities'] : [];
        $dependencies = is_array($manifest) && isset($manifest['dependencies']) ? (array)$manifest['dependencies'] : [];

        $testDir = $root . '/tests/Integration/Plugins/' . $entry;
        $hasTests = is_dir($testDir) || file_exists($root . '/tests/Unit/' . $entry . 'Test.php');

        $record = [
            'id' => $id,
            'name' => $entry,
            'type' => $type,
            'version' => $version,
            'directory' => str_replace($root . '/', '', $packageDir),
            'has_manifest' => is_array($manifest),
            'capabilities' => $capabilities,
            'dependencies' => $dependencies,
            'has_tests' => $hasTests,
            'status' => $hasTests ? 'stable' : 'beta',
        ];

        if ($type === 'module') {
            $inventory['modules'][] = $record;
        } else {
            $inventory['plugins'][] = $record;
        }
    }
}

$output = [
    'status' => 'success',
    'summary' => [
        'total_modules' => count($inventory['modules']),
        'total_plugins' => count($inventory['plugins']),
    ],
    'modules' => $inventory['modules'],
    'plugins' => $inventory['plugins'],
];

echo json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
