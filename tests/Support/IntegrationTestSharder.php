<?php

declare(strict_types=1);

namespace Tests\Support;

final class IntegrationTestSharder
{
    public static function getIntegrationTestFiles(): array
    {
        $dir = dirname(__DIR__) . '/Integration';
        $files = [];

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), 'Test.php')) {
                $files[] = $file->getRealPath();
            }
        }

        sort($files);
        return $files;
    }

    public static function getShardFiles(int $shardIndex, int $totalShards = 4): array
    {
        if ($shardIndex < 1 || $shardIndex > $totalShards) {
            throw new \InvalidArgumentException('Shard index must be between 1 and ' . $totalShards);
        }

        $allFiles = self::getIntegrationTestFiles();
        $targetShard = $shardIndex - 1;
        $shardFiles = [];

        foreach ($allFiles as $index => $filePath) {
            $relativePath = str_replace('\\', '/', substr($filePath, strlen(dirname(__DIR__)) + 1));
            $bucket = abs(crc32($relativePath)) % $totalShards;
            if ($bucket === $targetShard) {
                $shardFiles[] = $filePath;
            }
        }

        return $shardFiles;
    }
}
