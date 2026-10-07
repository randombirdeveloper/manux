<?php

declare(strict_types=1);

namespace App\Queue;

use App\Core\Path;

final class AllowedJobRegistry
{
    private static ?array $cachedJobs = null;

    public static function resolveAllowedJobs(): array
    {
        if (self::$cachedJobs !== null) {
            return self::$cachedJobs;
        }

        $jobs = [];
        $modulesDir = Path::app('Modules');
        $pluginsDir = Path::app('Plugins');
        $queueJobsDir = Path::app('Queue/Jobs');

        if (is_dir($queueJobsDir)) {
            $files = glob($queueJobsDir . '/*Job.php') ?: [];
            foreach ($files as $file) {
                $className = 'App\\Queue\\Jobs\\' . basename($file, '.php');
                if (class_exists($className)) {
                    $jobs[] = $className;
                }
            }
        }

        $searchDirs = array_merge(
            glob($modulesDir . '/*/Infrastructure/Queue/Jobs', GLOB_ONLYDIR) ?: [],
            glob($pluginsDir . '/*/Infrastructure/Queue/Jobs', GLOB_ONLYDIR) ?: []
        );

        foreach ($searchDirs as $dir) {
            $files = glob($dir . '/*Job.php') ?: [];
            foreach ($files as $file) {
                $content = (string)file_get_contents($file);
                if (preg_match('/namespace\s+([^;]+);/', $content, $nsMatch)) {
                    $ns = trim($nsMatch[1]);
                    $className = $ns . '\\' . basename($file, '.php');
                    if (class_exists($className)) {
                        $jobs[] = $className;
                    }
                }
            }
        }

        self::$cachedJobs = array_values(array_unique($jobs));

        return self::$cachedJobs;
    }

    public static function reset(): void
    {
        self::$cachedJobs = null;
    }
}
