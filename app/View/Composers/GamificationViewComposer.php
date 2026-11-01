<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\View\AvatarIdentityResolver;

final class GamificationViewComposer
{
    public static function compose(string $key, array $data): array
    {
        return match ($key) {
            'gamification/leaderboard' => self::composeLeaderboard($data),
            default => $data,
        };
    }

    private static function composeLeaderboard(array $data): array
    {
        $rawLeaderboard = (array)($data['leaderboard'] ?? []);
        $period = (string)($data['period'] ?? 'all_time');
        $sort = (string)($data['sort'] ?? 'reputation');
        $baseUrl = route('leaderboard.index');

        $formatEntry = static function (array|object $raw, int $rank): array {
            $row = (array)$raw;
            $uName = (string)($row['username'] ?? '');
            $uId = (int)($row['user_id'] ?? 0);

            return [
                'rank' => $rank,
                'username' => $uName,
                'userId' => $uId,
                'reputation' => (int)($row['reputation'] ?? 0),
                'threadsCount' => (int)($row['threads_count'] ?? 0),
                'postsCount' => (int)($row['posts_count'] ?? 0),
                'rankTitle' => (string)($row['rank_title'] ?? ''),
                'avatar' => (string)($row['avatar_path'] ?? $row['avatar'] ?? ''),
                'initials' => AvatarIdentityResolver::resolveInitials($uName !== '' ? $uName : 'M'),
                'profileUrl' => $uId > 0 ? route('user.profile', ['username' => $uName, 'id' => $uId]) : '',
                'isAnonymous' => !empty($row['is_anonymous']),
            ];
        };

        $rows = [];
        foreach ($rawLeaderboard as $idx => $entry) {
            $entryArr = (array)$entry;
            $rows[] = $formatEntry($entryArr, (int)($entryArr['rank'] ?? ($idx + 1)));
        }

        $topThree = array_slice($rawLeaderboard, 0, 3);
        $podiumConfigs = [
            1 => [
                'rank' => 2,
                'class' => 'podium-card--second',
                'medal_class' => 'podium-medal--second',
                'icon' => 'fa-medal',
                'badge' => (string)__('gamification.leaderboard.rank_2_badge'),
            ],
            0 => [
                'rank' => 1,
                'class' => 'podium-card--first',
                'medal_class' => 'podium-medal--first',
                'icon' => 'fa-crown',
                'badge' => (string)__('gamification.leaderboard.rank_1_badge'),
            ],
            2 => [
                'rank' => 3,
                'class' => 'podium-card--third',
                'medal_class' => 'podium-medal--third',
                'icon' => 'fa-award',
                'badge' => (string)__('gamification.leaderboard.rank_3_badge'),
            ],
        ];

        $podiumOrder = [];
        foreach ($podiumConfigs as $pos => $cfg) {
            if (isset($topThree[$pos])) {
                $item = $formatEntry($topThree[$pos], $cfg['rank']);
                $item['class'] = $cfg['class'];
                $item['medal_class'] = $cfg['medal_class'];
                $item['icon'] = $cfg['icon'];
                $item['badge'] = $cfg['badge'];
                $podiumOrder[] = $item;
            }
        }

        $i18nMap = [
            'points' => (string)__('gamification.leaderboard.points'),
            'threads' => (string)__('gamification.leaderboard.threads'),
            'posts' => (string)__('gamification.leaderboard.posts'),
            'member' => (string)__('gamification.leaderboard.member'),
            'rank' => (string)__('gamification.leaderboard.rank'),
            'anonymous_user' => (string)__('gamification.leaderboard.anonymous_user'),
            'no_results' => (string)__('gamification.leaderboard.no_results'),
            'sort_active' => (string)__('gamification.leaderboard.sort_active'),
            'sort_posts' => (string)__('gamification.leaderboard.sort_posts'),
            'sort_threads' => (string)__('gamification.leaderboard.sort_threads'),
            'rank_1_badge' => (string)__('gamification.leaderboard.rank_1_badge'),
            'rank_2_badge' => (string)__('gamification.leaderboard.rank_2_badge'),
            'rank_3_badge' => (string)__('gamification.leaderboard.rank_3_badge'),
        ];

        $data['period'] = $period;
        $data['sort'] = $sort;
        $data['leaderboardBaseUrl'] = $baseUrl;
        $data['topThree'] = $topThree;
        $data['podiumOrder'] = $podiumOrder;
        $data['leaderboard'] = $rows;
        $data['i18nJson'] = (string)json_encode($i18nMap);

        return $data;
    }
}
