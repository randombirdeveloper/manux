<?php

declare(strict_types=1);

use App\Domain\Entities\ServiceEndpointOverride;

$cacheFile = \App\Core\Path::storage('framework/cache/entity-metadata.cache.php');
$baseDir = \App\Core\Path::app();
$files = array_merge(
    glob($baseDir . '/Modules/*/Infrastructure/Persistence/Metadata/entity_metadata.php') ?: [],
    glob($baseDir . '/Modules/Migration/Infrastructure/Persistence/Metadata/migration_metadata.php') ?: [],
    glob($baseDir . '/Plugins/*/Metadata/entity_metadata.php') ?: []
);
$maxMtime = (int)@filemtime(__FILE__);
foreach ($files as $file) {
    $fileMtime = (int)@filemtime($file);
    if ($fileMtime > $maxMtime) {
        $maxMtime = $fileMtime;
    }
}
if (is_file($cacheFile) && (int)@filemtime($cacheFile) >= $maxMtime) {
    $cached = \App\Core\FileLoader::load($cacheFile);
    if (is_array($cached) && $cached !== []) {
        return $cached;
    }
}

$metadata = [
    ServiceEndpointOverride::class => [
        'table' => 'service_endpoint_overrides',
        'primary_key' => 'id',
        'version' => 'version',
        'columns' => [
            'id' => 'id',
            'tenant_id' => 'tenant_id',
            'service_key' => 'service_key',
            'endpoint_key' => 'endpoint_key',
            'url_template' => 'url_template',
            'is_enabled' => 'is_enabled',
            'version' => 'version',
            'updated_by' => 'updated_by',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
        ],
    ],
];

foreach ($files as $file) {
    $data = \App\Core\FileLoader::load($file);
    if (is_array($data)) {
        $metadata = array_merge($metadata, $data);
    }
}

$cacheDir = \App\Core\Path::storage('framework/cache');
if (is_dir($cacheDir) || @mkdir($cacheDir, 0775, true)) {
    @file_put_contents($cacheFile, "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($metadata, true) . ";\n", LOCK_EX);
}

return $metadata;
