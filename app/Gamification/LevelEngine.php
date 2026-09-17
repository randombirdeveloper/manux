<?php

declare(strict_types=1);

namespace App\Gamification;

final class LevelEngine
{
    private array $thresholds;

    public function __construct(?array $thresholds = null)
    {
        $this->thresholds = $thresholds ?? [
            1 => 0,
            2 => 50,
            3 => 150,
            4 => 300,
            5 => 500,
            6 => 750,
            7 => 1100,
            8 => 1500,
            9 => 2000,
            10 => 3000,
        ];
    }

    public function calculateLevel(int $xp): int
    {
        $level = 1;
        foreach ($this->thresholds as $lvl => $minXp) {
            if ($xp >= $minXp) {
                $level = (int)$lvl;
            } else {
                break;
            }
        }
        return $level;
    }

    public function getProgress(int $xp): array
    {
        $currentLevel = $this->calculateLevel($xp);
        $currentMin = $this->thresholds[$currentLevel] ?? 0;
        $nextLevel = $currentLevel + 1;
        $nextMin = $this->thresholds[$nextLevel] ?? ($currentMin * 2);

        $range = max(1, $nextMin - $currentMin);
        $currentInLevel = max(0, $xp - $currentMin);
        $percentage = min(100.0, max(0.0, round(($currentInLevel / $range) * 100, 1)));

        return [
            'level' => $currentLevel,
            'xp' => $xp,
            'current_level_min' => $currentMin,
            'next_level_min' => $nextMin,
            'xp_needed' => max(0, $nextMin - $xp),
            'percentage' => $percentage,
        ];
    }
}
