#!/usr/bin/env php
<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$migrationsDir = $root . '/database/migrations';
$checksumsFile = $root . '/database/migration-checksums.php';

$checksums = file_exists($checksumsFile) ? (array)require $checksumsFile : [];
$migrationFiles = glob($migrationsDir . '/*.php');
if (!is_array($migrationFiles)) {
    fwrite(STDERR, "Could not read migrations directory.\n");
    exit(1);
}

$prefixMap = [];
$violations = [];

foreach ($migrationFiles as $path) {
    $filename = basename($path);
    if (preg_match('/^(\d+)/', $filename, $matches) === 1) {
        $prefix = $matches[1];
        $prefixMap[$prefix][] = $filename;
    }
}

foreach ($migrationFiles as $path) {
    $filename = basename($path);
    if (isset($checksums[$filename])) {
        continue;
    }

    if (preg_match('/^(\d+)/', $filename, $matches) === 1) {
        $prefix = $matches[1];
        if (isset($prefixMap[$prefix]) && count($prefixMap[$prefix]) > 1) {
            $violations[] = "New migration '{$filename}' shares conflicting prefix '{$prefix}' with: " . implode(', ', $prefixMap[$prefix]);
        }
    }
}

if (!empty($violations)) {
    fwrite(STDERR, "Migration prefix audit failed:\n" . implode("\n", $violations) . "\n");
    exit(1);
}

fwrite(STDOUT, "Migration prefix audit passed. No new prefix collisions detected.\n");
exit(0);
