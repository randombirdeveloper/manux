<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Database\MemoryPdo;
use PDO;

final class MediaEntryStatsCalculator
{
    public static function calculate(PDO|MemoryPdo $pdo, int $userId, string $tenantId = 'default'): array
    {
        $stmt = $pdo->prepare('SELECT mi.type, me.status, COUNT(*) as count, AVG(me.score) as avg_score, SUM(me.progress_episodes) as sum_episodes, SUM(me.progress_chapters) as sum_chapters FROM media_entries me LEFT JOIN media_items mi ON me.media_item_id = mi.id WHERE me.tenant_id = :tenant_id AND me.user_id = :user_id GROUP BY mi.type, me.status');
        $stmt->execute([
            'tenant_id' => $tenantId,
            'user_id' => $userId,
        ]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stats = [
            'anime' => [
                'total_entries' => 0,
                'episodes_watched' => 0,
                'mean_score' => 0.0,
                'statuses' => [],
            ],
            'manga' => [
                'total_entries' => 0,
                'chapters_read' => 0.0,
                'mean_score' => 0.0,
                'statuses' => [],
            ],
        ];

        $animeScoreSum = 0.0;
        $animeScoreCount = 0;
        $mangaScoreSum = 0.0;
        $mangaScoreCount = 0;

        foreach ($rows as $row) {
            $type = (string)($row['type'] ?? 'anime');
            $status = (string)$row['status'];
            $count = (int)$row['count'];
            $avgScore = $row['avg_score'] !== null ? (float)$row['avg_score'] : null;

            if ($type === 'anime') {
                $stats['anime']['total_entries'] += $count;
                $stats['anime']['episodes_watched'] += (int)($row['sum_episodes'] ?? 0);
                $stats['anime']['statuses'][$status] = $count;
                if ($avgScore !== null && $avgScore > 0) {
                    $animeScoreSum += $avgScore * $count;
                    $animeScoreCount += $count;
                }
            } else {
                $stats['manga']['total_entries'] += $count;
                $stats['manga']['chapters_read'] += (float)($row['sum_chapters'] ?? 0.0);
                $stats['manga']['statuses'][$status] = $count;
                if ($avgScore !== null && $avgScore > 0) {
                    $mangaScoreSum += $avgScore * $count;
                    $mangaScoreCount += $count;
                }
            }
        }

        if ($animeScoreCount > 0) {
            $stats['anime']['mean_score'] = round($animeScoreSum / $animeScoreCount, 2);
        }
        if ($mangaScoreCount > 0) {
            $stats['manga']['mean_score'] = round($mangaScoreSum / $mangaScoreCount, 2);
        }

        return $stats;
    }
}
