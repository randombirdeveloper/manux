<?php

declare(strict_types=1);

$metadata = [];
$baseDir = \App\Core\Path::app();
$files = array_merge(
    glob($baseDir . '/Modules/*/Infrastructure/Persistence/Metadata/entity_metadata.php') ?: [],
    glob($baseDir . '/Plugins/*/Metadata/entity_metadata.php') ?: []
);
foreach ($files as $file) {
    $data = \App\Core\FileLoader::load($file);
    if (is_array($data)) {
        $metadata = array_merge($metadata, $data);
    }
}

return $metadata;
