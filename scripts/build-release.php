<?php

declare(strict_types=1);

use App\Security\ExtensionSigner;

$baseDir = dirname(__DIR__);
$manifestPath = $baseDir . '/release/manifest.json';

if (!file_exists($manifestPath)) {
    fwrite(STDERR, "Error: Missing canonical release/manifest.json\n");
    exit(1);
}

$manifest = json_decode((string)file_get_contents($manifestPath), true);
if (!is_array($manifest) || empty($manifest['version'])) {
    fwrite(STDERR, "Error: Invalid release/manifest.json\n");
    exit(1);
}

$version = (string)$manifest['version'];
$releaseChannel = (string)($manifest['releaseChannel'] ?? 'stable');
$sourceDateEpoch = (int)(getenv('SOURCE_DATE_EPOCH') ?: 1700000000);

$customStaging = null;
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--staging-dir=')) {
        $customStaging = substr($arg, 14);
    }
}

$distDir = $customStaging !== null
    ? (str_starts_with($customStaging, '/') ? $customStaging : $baseDir . DIRECTORY_SEPARATOR . $customStaging)
    : $baseDir . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'staging' . DIRECTORY_SEPARATOR . 'release-' . bin2hex(random_bytes(6));

$extDistDir = $distDir . DIRECTORY_SEPARATOR . 'extensions';

if (!is_dir($distDir)) {
    mkdir($distDir, 0755, true);
}
if (!is_dir($extDistDir)) {
    mkdir($extDistDir, 0755, true);
}

$sharedHostingOnly = in_array('--shared-hosting', $argv, true) || in_array('--no-sign', $argv, true);
$signingKey = getenv('MANUX_RELEASE_PRIVATE_KEY') ?: '';
if (!$sharedHostingOnly && $signingKey === '') {
    fwrite(STDERR, "Error: MANUX_RELEASE_PRIVATE_KEY is required for release build.\n");
    exit(1);
}

$checksums = [];
$sharedHostingZipName = "manux-shared-hosting-{$version}.zip";
$sharedHostingZipPath = $distDir . DIRECTORY_SEPARATOR . $sharedHostingZipName;

if (file_exists($sharedHostingZipPath)) {
    @unlink($sharedHostingZipPath);
}

$zip = new ZipArchive();
if ($zip->open($sharedHostingZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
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
    'resources',
    'routes',
    'themes',
    'vendor',
    'bin',
    'release',
];

$includeFiles = [
    'index.php',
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
    '#^public/uploads/#',
    '#^public/install\.lock$#',
    '#^vendor/(phpunit|phpstan|friendsofphp|nikic|sebastian|theseer|phar-io|myclabs|react|clue|evenement|fidry|ergebnis|bin)/#',
    '#\.sqlite#',
    '#\.tmp$#',
    '#\.log$#',
    '#\.cache$#',
    '#\.DS_Store#',
    '#Thumbs\.db#',
    '#/\.git#',
];

$collectedFiles = [];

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
                $collectedFiles[$normalizedRelative] = $filePath;
            }
        }
    }
}

foreach ($includeFiles as $file) {
    $fullFile = $baseDir . DIRECTORY_SEPARATOR . $file;
    if (file_exists($fullFile)) {
        $collectedFiles[$file] = $fullFile;
    }
}

ksort($collectedFiles);

foreach ($collectedFiles as $relPath => $absPath) {
    $zip->addFile($absPath, $relPath);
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
sort($emptyDirs);

foreach ($emptyDirs as $dir) {
    $zip->addEmptyDir($dir);
}

for ($i = 0; $i < $zip->numFiles; $i++) {
    $zip->setMtimeIndex($i, $sourceDateEpoch);
}

$zip->close();
$checksums[$sharedHostingZipName] = hash_file('sha256', $sharedHostingZipPath);

if ($sharedHostingOnly || $signingKey === '') {
    echo "Shared hosting release archive generated successfully:\n";
    echo " - Archive: {$sharedHostingZipPath}\n";
    echo " - SHA256:  {$checksums[$sharedHostingZipName]}\n";
    exit(0);
}

require_once $baseDir . '/app/Security/ExtensionSigner.php';
$signer = new ExtensionSigner();

$officialExtensionsDir = $baseDir . DIRECTORY_SEPARATOR . 'extensions' . DIRECTORY_SEPARATOR . 'official';
$officialExts = glob($officialExtensionsDir . '/*', GLOB_ONLYDIR) ?: [];
sort($officialExts);

foreach ($officialExts as $extDir) {
    $manifestPath = $extDir . DIRECTORY_SEPARATOR . 'extension.json';
    if (!file_exists($manifestPath)) {
        continue;
    }

    $extManifest = json_decode((string)file_get_contents($manifestPath), true);
    if (!is_array($extManifest) || empty($extManifest['id'])) {
        continue;
    }

    $extId = (string)$extManifest['id'];
    $extVersion = (string)($extManifest['version'] ?? $version);
    $extZipName = "{$extId}-{$extVersion}.zip";
    $extZipPath = $extDistDir . DIRECTORY_SEPARATOR . $extZipName;

    if (file_exists($extZipPath)) {
        @unlink($extZipPath);
    }

    $signer->signPackage($extDir, $extManifest, $signingKey, 'manux-official-2026');

    $extZip = new ZipArchive();
    if ($extZip->open($extZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        continue;
    }

    $extFiles = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($extDir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );

    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $filePath = $file->getRealPath();
            $relativePath = substr($filePath, strlen($extDir) + 1);
            $normalizedRelative = str_replace('\\', '/', $relativePath);
            $extFiles[$normalizedRelative] = $filePath;
        }
    }
    ksort($extFiles);

    foreach ($extFiles as $relPath => $absPath) {
        if ($relPath === 'extension.json') {
            $extZip->addFromString('extension.json', (string)json_encode($extManifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        } else {
            $extZip->addFile($absPath, $relPath);
        }
    }

    for ($i = 0; $i < $extZip->numFiles; $i++) {
        $extZip->setMtimeIndex($i, $sourceDateEpoch);
    }

    $extZip->close();
    $checksums["extensions/{$extZipName}"] = hash_file('sha256', $extZipPath);
}

ksort($checksums);
$checksumsFile = $distDir . DIRECTORY_SEPARATOR . 'checksums.sha256';
$checksumLines = [];
foreach ($checksums as $file => $hash) {
    $checksumLines[] = "{$hash}  {$file}";
}
file_put_contents($checksumsFile, implode(PHP_EOL, $checksumLines) . PHP_EOL);

$sbom = [
    'bomFormat' => 'CycloneDX',
    'specVersion' => '1.5',
    'serialNumber' => 'urn:uuid:00000000-0000-0000-0000-000000000000',
    'version' => 1,
    'metadata' => [
        'timestamp' => gmdate('Y-m-d\TH:i:s\Z', $sourceDateEpoch),
        'component' => [
            'name' => 'manux',
            'version' => $version,
            'type' => 'application',
        ],
    ],
    'components' => [],
];

$composerLockPath = $baseDir . '/composer.lock';
if (file_exists($composerLockPath)) {
    $lockData = json_decode((string)file_get_contents($composerLockPath), true);
    $packages = (array)($lockData['packages'] ?? []);
    foreach ($packages as $pkg) {
        $sbom['components'][] = [
            'name' => (string)($pkg['name'] ?? ''),
            'version' => (string)($pkg['version'] ?? ''),
            'type' => 'library',
            'purl' => 'pkg:composer/' . ($pkg['name'] ?? '') . '@' . ($pkg['version'] ?? ''),
        ];
    }
}

$sbomPath = $distDir . DIRECTORY_SEPARATOR . 'bom.json';
file_put_contents($sbomPath, (string)json_encode($sbom, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL);

$provenance = [
    'version' => $version,
    'releaseChannel' => $releaseChannel,
    'builtAt' => gmdate('Y-m-d\TH:i:s\Z', $sourceDateEpoch),
    'checksums' => $checksums,
    'signingKeyId' => 'manux-official-2026',
];
$provenanceDigest = hash('sha256', (string)json_encode($provenance, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
$provenance['digest'] = $provenanceDigest;

$provenancePath = $distDir . DIRECTORY_SEPARATOR . 'provenance.json';
file_put_contents($provenancePath, (string)json_encode($provenance, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL);

echo "Release build completed successfully.\n";
echo "Artifacts generated in: {$distDir}\n";
foreach ($checksums as $file => $hash) {
    echo " - {$file} ({$hash})\n";
}
