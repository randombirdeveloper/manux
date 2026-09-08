<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class RawSqlAllowlistTest extends TestCase
{
    private const ALLOWED_CLASSES = [
        'SchemaDriftInspector',
        'BackupManager',
        'DefaultMaintenanceManager',
        'DefaultSystemMetricsProvider',
        'DatabaseSearchFallback',
        'DatabaseFeedQueryPort',
        'DatabaseAnalyticsQueryPort',
        'DefaultSimilarTopicFinder',
        'DefaultDirectMessageManager',
        'DatabaseDirectMessageRepository',
        'DatabasePostReactionRepository',
        'DatabaseQuestRepository',
        'DatabaseShopRepository',
        'DatabaseLeaderboardQueryPort',
        'DatabaseNotificationQueryPort',
        'DatabaseNotificationCommandPort',
        'DatabasePurchaseRepository',
        'EntityManagerThreadPrefixRepository',
        'DatabaseReputationStoreRepository',
        'SystemReadinessProbe',
        'DatabaseOverviewQueryPort',
        'DatabaseOverviewSettingsRepository',
        'EntityManagerPostRepository',
    ];

    public function testOnlyAllowlistedInfrastructureAdaptersExecuteRawSql(): void
    {
        $appDir = dirname(__DIR__, 2) . '/app';
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($appDir));
        $violations = [];

        foreach ($iterator as $file) {
            if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
                continue;
            }

            $path = $file->getPathname();
            $relativePath = str_replace($appDir . '/', '', $path);

            if (str_starts_with($relativePath, 'Database/')) {
                continue;
            }

            if (str_contains($relativePath, '/Migrations/')) {
                continue;
            }

            $content = (string)file_get_contents($path);

            if (preg_match('/->(?:prepare|exec|query)\s*\(/', $content) === 1) {
                $className = pathinfo($path, PATHINFO_FILENAME);
                if (!in_array($className, self::ALLOWED_CLASSES, true)) {
                    $violations[] = $relativePath . " ({$className} is not in allowlist)";
                }
            }
        }

        self::assertSame([], $violations);
    }
}
