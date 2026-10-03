<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$migrationsDir = $root . '/database/migrations';
$checksumsFile = $root . '/database/migration-checksums.php';

$checksums = file_exists($checksumsFile) ? (array)require $checksumsFile : [];

$files = scandir($migrationsDir) ?: [];
$migrationList = [];

foreach ($files as $file) {
    if ($file === '.' || $file === '..' || !str_ends_with($file, '.php')) {
        continue;
    }

    $filePath = $migrationsDir . '/' . $file;
    $content = (string)file_get_contents($filePath);
    $sha256 = hash('sha256', $content);
    $recordedChecksum = (string)($checksums[$file] ?? '');

    preg_match('/class\s+([A-Za-z0-9_]+)/', $content, $classMatches);
    $className = $classMatches[1] ?? 'anonymous';

    $hasTenantColumn = str_contains($content, 'tenant_id');

    $migrationList[] = [
        'file' => $file,
        'class' => $className,
        'has_tenant_column' => $hasTenantColumn,
        'checksum' => $sha256,
        'checksum_matches' => ($recordedChecksum === '' || $recordedChecksum === $sha256),
    ];
}

usort($migrationList, static fn(array $a, array $b): int => strcmp($a['file'], $b['file']));

$tenantAwareCount = 0;
foreach ($migrationList as $m) {
    if ($m['has_tenant_column']) {
        $tenantAwareCount++;
    }
}

$output = [
    'status' => 'success',
    'total_migrations' => count($migrationList),
    'tenant_aware_migrations' => $tenantAwareCount,
    'migrations' => $migrationList,
];

echo json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
