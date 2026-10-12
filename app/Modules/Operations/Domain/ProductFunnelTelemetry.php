<?php

declare(strict_types=1);

namespace App\Modules\Operations\Domain;

final class ProductFunnelTelemetry
{
    public function __construct(
        private readonly array $counts = [],
        private readonly array $healthMetrics = []
    ) {
    }

    public function getConversionRates(): array
    {
        $visitors = max(1, (int)($this->counts['visitor'] ?? 0));
        $registrations = max(0, (int)($this->counts['registration'] ?? 0));
        $profileEdits = max(0, (int)($this->counts['first_profile_edit'] ?? 0));
        $firstContent = max(0, (int)($this->counts['first_content'] ?? 0));
        $firstInteraction = max(0, (int)($this->counts['first_interaction'] ?? 0));
        $retention7d = max(0, (int)($this->counts['retention_7d'] ?? 0));
        $active30d = max(0, (int)($this->counts['active_30d'] ?? 0));

        $regBase = max(1, $registrations);

        return [
            'visitor_to_registration' => round(($registrations / $visitors) * 100, 2),
            'registration_to_profile' => round(($profileEdits / $regBase) * 100, 2),
            'registration_to_first_post' => round(($firstContent / $regBase) * 100, 2),
            'first_post_to_interaction' => round(($firstInteraction / max(1, $firstContent)) * 100, 2),
            'retention_7d_rate' => round(($retention7d / $regBase) * 100, 2),
            'retention_30d_rate' => round(($active30d / $regBase) * 100, 2),
        ];
    }

    public function getCommunityHealth(): array
    {
        $dau = max(0, (int)($this->healthMetrics['dau'] ?? 0));
        $wau = max(0, (int)($this->healthMetrics['wau'] ?? 0));
        $mau = max(1, (int)($this->healthMetrics['mau'] ?? 1));

        $unansweredRate = (float)($this->healthMetrics['unanswered_topic_rate'] ?? 0.0);
        $firstResponseMinutes = (float)($this->healthMetrics['first_response_time_minutes'] ?? 0.0);
        $acceptedSolutionRate = (float)($this->healthMetrics['accepted_solution_rate'] ?? 0.0);

        return [
            'dau' => $dau,
            'wau' => $wau,
            'mau' => $mau,
            'stickiness_ratio' => round(($dau / $mau) * 100, 2),
            'unanswered_topic_rate' => round($unansweredRate, 2),
            'first_response_time_minutes' => round($firstResponseMinutes, 2),
            'accepted_solution_rate' => round($acceptedSolutionRate, 2),
        ];
    }

    public function toArray(): array
    {
        return [
            'counts' => $this->counts,
            'conversions' => $this->getConversionRates(),
            'community_health' => $this->getCommunityHealth(),
        ];
    }
}
