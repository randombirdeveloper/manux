<?php

declare(strict_types=1);

namespace App\Plugins\BadgePlugin\Services;

use App\Plugins\BadgePlugin\Domain\BadgeRule;
use App\Plugins\Ports\UserProgressPort;

final class BadgeRuleEvaluator
{
    public function __construct(
        private readonly ?UserProgressPort $progressPort = null
    ) {
    }

    public function evaluate(BadgeRule $rule, int $userId, array $context = [], string $tenantId = 'default'): array
    {
        $type = $rule->getType();
        $threshold = $rule->getThreshold();
        $currentValue = 0.0;

        switch ($type) {
            case BadgeRule::TYPE_EPISODES_WATCHED:
                if (isset($context['episodes_watched'])) {
                    $currentValue = (float)$context['episodes_watched'];
                } elseif ($this->progressPort !== null) {
                    $currentValue = (float)$this->progressPort->getWatchedEpisodesCount($userId, $tenantId);
                }
                break;

            case BadgeRule::TYPE_CHAPTERS_READ:
                if (isset($context['chapters_read'])) {
                    $currentValue = (float)$context['chapters_read'];
                } elseif ($this->progressPort !== null) {
                    $currentValue = (float)$this->progressPort->getReadChaptersCount($userId, $tenantId);
                }
                break;

            case BadgeRule::TYPE_REPUTATION:
                $currentValue = (float)($context['reputation'] ?? 0);
                break;

            case BadgeRule::TYPE_LORE_APPROVED:
                $currentValue = (float)($context['lore_approved'] ?? 0);
                break;

            case BadgeRule::TYPE_GENRE_COUNT:
                $genre = $rule->getTargetKey() ?? 'all';
                $genres = (array)($context['genres'] ?? []);
                $currentValue = (float)($genres[$genre] ?? 0);
                break;

            case BadgeRule::TYPE_CUSTOM:
                $key = $rule->getTargetKey() ?? 'custom';
                $customMetrics = (array)($context['custom'] ?? []);
                $currentValue = (float)($customMetrics[$key] ?? 0);
                break;
        }

        $isEligible = $currentValue >= $threshold;
        $progressPct = $threshold > 0 ? min(100.0, max(0.0, round(($currentValue / $threshold) * 100, 1))) : 100.0;

        $reason = $rule->getDescription() ?? (string)__('plugins.badge.rule_reason', [
            'type' => $type,
            'current' => (string)$currentValue,
            'threshold' => (string)$threshold,
        ]);

        return [
            'is_eligible' => $isEligible,
            'current_value' => $currentValue,
            'threshold' => $threshold,
            'percentage' => $progressPct,
            'reason' => $reason,
        ];
    }
}
