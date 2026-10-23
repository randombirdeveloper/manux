<?php

declare(strict_types=1);

use App\Domain\Entities\ServiceEndpointOverride;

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

$baseDir = \App\Core\Path::app();
$files = array_merge(
    glob($baseDir . '/Modules/*/Infrastructure/Persistence/Metadata/entity_metadata.php') ?: [],
    glob($baseDir . '/Modules/Migration/Infrastructure/Persistence/Metadata/migration_metadata.php') ?: [],
    glob($baseDir . '/Plugins/*/Metadata/entity_metadata.php') ?: []
);

foreach ($files as $file) {
    $data = \App\Core\FileLoader::load($file);
    if (is_array($data)) {
        $metadata = array_merge($metadata, $data);
    }
}

return $metadata;
