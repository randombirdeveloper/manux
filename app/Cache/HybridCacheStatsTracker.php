<?php

declare(strict_types=1);

namespace App\Cache;

final class HybridCacheStatsTracker
{
    private int $hits = 0;
    private int $misses = 0;
    private int $l1Hits = 0;
    private int $l2Hits = 0;
    private int $staleHits = 0;

    public function recordHit(): void
    {
        $this->hits++;
    }

    public function recordMiss(): void
    {
        $this->misses++;
    }

    public function recordL1Hit(): void
    {
        $this->l1Hits++;
    }

    public function recordL2Hit(): void
    {
        $this->l2Hits++;
    }

    public function recordStaleHit(): void
    {
        $this->staleHits++;
    }

    public function recordStaleCombinedHit(): void
    {
        $this->hits++;
        $this->l1Hits++;
        $this->staleHits++;
    }

    public function getStats(int $l1Count, int $maxL1Items, int $estimatedL1Bytes): array
    {
        $total = $this->hits + $this->misses;
        $ratio = $total > 0 ? round(($this->hits / $total) * 100.0, 1) : 0.0;

        return [
            'hits' => $this->hits,
            'misses' => $this->misses,
            'l1_hits' => $this->l1Hits,
            'l2_hits' => $this->l2Hits,
            'stale_hits' => $this->staleHits,
            'l1_count' => $l1Count,
            'max_l1_items' => $maxL1Items,
            'hit_ratio_percent' => $ratio,
            'estimated_l1_bytes' => $estimatedL1Bytes,
        ];
    }

    public function reset(): void
    {
        $this->hits = 0;
        $this->misses = 0;
        $this->l1Hits = 0;
        $this->l2Hits = 0;
        $this->staleHits = 0;
    }
}
