<?php

declare(strict_types=1);

use App\Assets\AssetOutputCleaner;

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$cleaner = new AssetOutputCleaner(
    $root . '/public/assets',
    $root . '/storage/asset-quarantine'
);
$arguments = array_slice($argv ?? [], 1);
$restoreArgument = array_values(array_filter(
    $arguments,
    static fn(string $argument): bool => str_starts_with($argument, '--restore=')
))[0] ?? null;

if (is_string($restoreArgument)) {
    $result = $cleaner->restore(substr($restoreArgument, strlen('--restore=')));
    $mode = 'restore';
} elseif (in_array('--apply', $arguments, true)) {
    $result = $cleaner->quarantine($root . '/public/assets/manifest.json');
    $mode = 'apply';
} else {
    $result = ['files' => $cleaner->preview($root . '/public/assets/manifest.json')];
    $mode = 'dry-run';
}

echo json_encode(
    ['mode' => $mode, 'result' => $result],
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
) . PHP_EOL;
