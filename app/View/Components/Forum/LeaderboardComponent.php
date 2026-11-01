<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Modules\Engagement\Application\Service\LeaderboardQueryService;
use App\View\Components\AbstractComponent;

class LeaderboardComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'leaderboard';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'trophy';
    }

    public function getDefaultProps(): array
    {
        return [
            'period' => 'all_time',
            'limit' => 5,
            'show_podium' => false,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'period' => 'select:all_time,monthly,weekly',
            'limit' => 'number',
            'show_podium' => 'boolean',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $period = in_array((string)($p['period'] ?? 'all_time'), ['all_time', 'monthly', 'weekly'], true)
            ? (string)$p['period']
            : 'all_time';
        $limit = max(1, min((int)($p['limit'] ?? 5), 50));
        $showPodium = (bool)($p['show_podium'] ?? false);

        $leaderboard = $slots['leaderboard'] ?? null;
        if (!is_array($leaderboard)) {
            $queryService = function_exists('app') && app()->has(LeaderboardQueryService::class)
                ? app(LeaderboardQueryService::class)
                : new LeaderboardQueryService();
            $leaderboard = $queryService->getLeaderboard($period, $limit);
        }

        $formatInitials = static function (string $name): string {
            $clean = trim((string)preg_replace('/^@/', '', $name));
            if ($clean === '') {
                return '??';
            }
            $converted = strtr($clean, ['i' => 'İ', 'ı' => 'I']);
            return mb_strtoupper(mb_substr($converted, 0, 2, 'UTF-8'), 'UTF-8');
        };

        $podium = [];
        if ($showPodium && count($leaderboard) >= 3) {
            $topThree = array_slice($leaderboard, 0, 3);
            foreach ([1, 0, 2] as $idx) {
                if (!isset($topThree[$idx])) {
                    continue;
                }
                $item = $topThree[$idx];
                $uRank = (int)($item['rank'] ?? ($idx + 1));
                $podium[] = [
                    'username' => (string)($item['username'] ?? ''),
                    'points' => number_format((int)($item['reputation'] ?? 0)),
                    'rank' => $uRank,
                    'initials' => $formatInitials((string)($item['username'] ?? '')),
                    'crown_class' => $uRank === 1 ? 'text-warning' : ($uRank === 2 ? 'text-muted' : 'text-amber-700'),
                ];
            }
        }

        $rows = [];
        foreach ($leaderboard as $index => $row) {
            $rank = (int)($row['rank'] ?? ($index + 1));
            $userId = (int)($row['user_id'] ?? 0);
            $rows[] = [
                'rank' => $rank,
                'username' => (string)($row['username'] ?? ''),
                'points' => number_format((int)($row['reputation'] ?? 0)),
                'title_badge' => (string)($row['rank_title'] ?? ''),
                'initials' => $formatInitials((string)($row['username'] ?? '')),
                'is_anonymous' => !empty($row['is_anonymous']),
                'profile_url' => function_exists('route')
                    ? route('user.profile', ['username' => $row['username'] ?? '', 'id' => (string)$userId])
                    : url('/u/' . rawurlencode((string)($row['username'] ?? ''))),
            ];
        }

        return $this->renderView('theme.default.block.forum.leaderboard', [
            'title' => !empty($p['title']) ? (string)$p['title'] : (string)__('gamification.leaderboard.title'),
            'points_label' => (string)__('gamification.leaderboard.points'),
            'view_all_label' => (string)__('components.forum.view_all_topics'),
            'leaderboard_url' => route('leaderboard.index'),
            'no_results' => (string)__('gamification.leaderboard.no_results'),
            'podium' => $podium,
            'rows' => $rows,
        ]);
    }
}
