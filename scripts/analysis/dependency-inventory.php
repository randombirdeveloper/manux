<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

$rootDir = dirname(__DIR__, 2);
$outputDir = $rootDir . '/storage/framework/baseline';
if (!is_dir($outputDir)) {
    mkdir($outputDir, 0777, true);
}

$scanDirs = [
    $rootDir . '/app',
    $rootDir . '/framework/src',
];

$inventory = [];

foreach ($scanDirs as $scanDir) {
    if (!is_dir($scanDir)) {
        continue;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($scanDir, RecursiveDirectoryIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if (!$file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }

        $path = $file->getPathname();
        $relPath = str_replace($rootDir . '/', '', $path);
        $content = (string)file_get_contents($path);

        $uses = [];
        if (preg_match_all('/^use\s+([^;]+);/m', $content, $matches)) {
            $uses = array_map('trim', $matches[1]);
        }

        $classExists = [];
        if (preg_match_all('/class_exists\s*\(\s*([^\)]+)\s*\)/', $content, $matches)) {
            $classExists = array_map('trim', $matches[1]);
        }

        $news = [];
        if (preg_match_all('/new\s+([a-zA-Z0-9_\\\\]+)\s*\(/', $content, $matches)) {
            $news = array_values(array_unique($matches[1]));
        }

        $inventory[$relPath] = [
            'uses_count' => count($uses),
            'uses' => $uses,
            'class_exists' => $classExists,
            'new_instantiations' => $news,
        ];
    }
}

file_put_contents(
    $outputDir . '/dependency_inventory.json',
    json_encode($inventory, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
);

echo "Dependency inventory successfully generated for " . count($inventory) . " PHP files.\n";
