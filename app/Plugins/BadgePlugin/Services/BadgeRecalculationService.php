<?php

declare(strict_types=1);

namespace App\Plugins\BadgePlugin\Services;

use App\Plugins\BadgePlugin\Domain\BadgeRule;

final class BadgeRecalculationService
{
    public function __construct(
        private readonly BadgeRuleEvaluator $evaluator
    ) {
    }

    public function recalculateForUser(
        int $userId,
        array $badgesWithRules,
        array $alreadyAwardedBadgeIds = [],
        array $userMetricsContext = [],
        string $tenantId = 'default'
    ): array {
        $newlyAwarded = [];
        $evaluationLog = [];

        foreach ($badgesWithRules as $badge) {
            $badgeId = (int)$badge['id'];
            $badgeName = (string)($badge['name'] ?? 'Badge #' . $badgeId);
            $rulesData = (array)($badge['rules'] ?? []);

            if (in_array($badgeId, $alreadyAwardedBadgeIds, true)) {
                $evaluationLog[$badgeId] = [
                    'badge_id' => $badgeId,
                    'badge_name' => $badgeName,
                    'status' => 'already_awarded',
                    'awarded' => false,
                ];
                continue;
            }

            $allRulesPassed = true;
            $ruleResults = [];

            if (empty($rulesData)) {
                $allRulesPassed = false;
            } else {
                foreach ($rulesData as $ruleItem) {
                    $rule = $ruleItem instanceof BadgeRule ? $ruleItem : BadgeRule::fromArray((array)$ruleItem);
                    $result = $this->evaluator->evaluate($rule, $userId, $userMetricsContext, $tenantId);
                    $ruleResults[] = $result;

                    if (!$result['is_eligible']) {
                        $allRulesPassed = false;
                    }
                }
            }

            $evaluationLog[$badgeId] = [
                'badge_id' => $badgeId,
                'badge_name' => $badgeName,
                'status' => $allRulesPassed ? 'eligible' : 'ineligible',
                'awarded' => $allRulesPassed,
                'rules' => $ruleResults,
                'awarded_at' => $allRulesPassed ? date('Y-m-d H:i:s') : null,
            ];

            if ($allRulesPassed) {
                $newlyAwarded[] = [
                    'badge_id' => $badgeId,
                    'badge_name' => $badgeName,
                    'awarded_at' => date('Y-m-d H:i:s'),
                    'reasons' => array_column($ruleResults, 'reason'),
                ];
            }
        }

        return [
            'user_id' => $userId,
            'awarded_count' => count($newlyAwarded),
            'newly_awarded' => $newlyAwarded,
            'evaluation_log' => $evaluationLog,
        ];
    }
}
