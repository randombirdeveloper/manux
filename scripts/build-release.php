<?php

declare(strict_types=1);

$baseDir = dirname(__DIR__);
$version = '2.2.0';

$distDir = $baseDir . DIRECTORY_SEPARATOR . 'dist';
$extDistDir = $distDir . DIRECTORY_SEPARATOR . 'extensions';

if (!is_dir($distDir)) {
    mkdir($distDir, 0755, true);
}
if (!is_dir($extDistDir)) {
    mkdir($extDistDir, 0755, true);
}

$checksums = [];

$sharedHostingZipName = "manux-shared-hosting-{$version}.zip";
$sharedHostingZipPath = $distDir . DIRECTORY_SEPARATOR . $sharedHostingZipName;

if (file_exists($sharedHostingZipPath)) {
    @unlink($sharedHostingZipPath);
}

$zip = new ZipArchive();
if ($zip->open($sharedHostingZipPath, ZipArchive::CREATE) !== true) {
    fwrite(STDERR, "Failed to create shared hosting release archive.\n");
    exit(1);
}

$includeDirs = [
    'app',
    'bootstrap',
    'config',
    'database',
    'framework',
    'lang',
    'public',
    'routes',
    'themes',
    'vendor',
    'bin',
];

$includeFiles = [
    '.htaccess',
    '.env.example',
    'README.md',
    'CHANGELOG.md',
    'composer.json',
    'composer.lock',
    'server.php',
];

$excludePatterns = [
    '#^app/GraphQL#',
    '#^app/Search/Meilisearch#',
    '#^app/Realtime/Mercure#',
    '#^app/Storage/S3Compatible#',
    '#^app/Cache/Redis#',
    '#^app/Queue/drivers/Redis#',
    '#^app/Monitoring/Telemetry/Redis#',
    '#^app/Resilience/Redlock#',
    '#\.sqlite#',
    '#\.tmp$#',
    '#\.log$#',
    '#\.cache$#',
    '#\.DS_Store#',
    '#Thumbs\.db#',
    '#/\.git#',
];

foreach ($includeDirs as $dir) {
    $fullDir = $baseDir . DIRECTORY_SEPARATOR . $dir;
    if (!is_dir($fullDir)) {
        continue;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($fullDir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );

    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $filePath = $file->getRealPath();
            $relativePath = substr($filePath, strlen($baseDir) + 1);
            $normalizedRelative = str_replace('\\', '/', $relativePath);

            $excluded = false;
            foreach ($excludePatterns as $pattern) {
                if (preg_match($pattern, $normalizedRelative)) {
                    $excluded = true;
                    break;
                }
            }

            if (!$excluded) {
                $zip->addFile($filePath, $normalizedRelative);
            }
        }
    }
}

foreach ($includeFiles as $file) {
    $fullFile = $baseDir . DIRECTORY_SEPARATOR . $file;
    if (file_exists($fullFile)) {
        $zip->addFile($fullFile, $file);
    }
}

$emptyDirs = [
    'plugins',
    'storage/backups',
    'storage/logs',
    'storage/framework/cache',
    'storage/framework/views',
    'storage/framework/sessions',
    'storage/framework/queue',
    'storage/framework/extensions',
    'public/uploads',
];

foreach ($emptyDirs as $dir) {
    $zip->addEmptyDir($dir);
}

$zip->close();

$checksums[$sharedHostingZipName] = hash_file('sha256', $sharedHostingZipPath);

require_once $baseDir . '/app/Security/ExtensionSigner.php';
$signer = new \App\Security\ExtensionSigner();
$signingKey = getenv('MANUX_RELEASE_PRIVATE_KEY') ?: 'manux-official-release-key-secret';

$officialExtensionsDir = $baseDir . DIRECTORY_SEPARATOR . 'extensions' . DIRECTORY_SEPARATOR . 'official';
$officialExts = glob($officialExtensionsDir . '/*', GLOB_ONLYDIR) ?: [];

foreach ($officialExts as $extDir) {
    $manifestPath = $extDir . DIRECTORY_SEPARATOR . 'extension.json';
    if (!file_exists($manifestPath)) {
        continue;
    }

    $manifest = json_decode((string)file_get_contents($manifestPath), true);
    if (!is_array($manifest) || empty($manifest['id'])) {
        continue;
    }

    $extId = (string)$manifest['id'];
    $extVersion = (string)($manifest['version'] ?? $version);
    $extZipName = "{$extId}-{$extVersion}.zip";
    $extZipPath = $extDistDir . DIRECTORY_SEPARATOR . $extZipName;

    if (file_exists($extZipPath)) {
        @unlink($extZipPath);
    }

    $signer->signPackage($extDir, $manifest, $signingKey, 'manux-official-2026');

    $extZip = new ZipArchive();
    if ($extZip->open($extZipPath, ZipArchive::CREATE) !== true) {
        continue;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($extDir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );

    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $filePath = $file->getRealPath();
            $relativePath = substr($filePath, strlen($extDir) + 1);
            $normalizedRelative = str_replace('\\', '/', $relativePath);

            if ($normalizedRelative === 'extension.json') {
                $extZip->addFromString('extension.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            } else {
                $extZip->addFile($filePath, $normalizedRelative);
            }
        }
    }

    $extZip->close();
    $checksums["extensions/{$extZipName}"] = hash_file('sha256', $extZipPath);
}

$checksumsFile = $distDir . DIRECTORY_SEPARATOR . 'checksums.sha256';
$checksumLines = [];
foreach ($checksums as $file => $hash) {
    $checksumLines[] = "{$hash}  {$file}";
}
file_put_contents($checksumsFile, implode(PHP_EOL, $checksumLines) . PHP_EOL);

echo "Release build completed successfully.\n";
echo "Artifacts generated in: {$distDir}\n";
foreach ($checksums as $file => $hash) {
    echo " - {$file} ({$hash})\n";
}
