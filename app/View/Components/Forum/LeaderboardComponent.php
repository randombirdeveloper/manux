<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Application\Gamification\LeaderboardQueryService;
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

        $title = (string)__('gamification.leaderboard.title');
        $pointsLabel = (string)__('gamification.leaderboard.points');
        $viewAllLabel = (string)__('components.forum.view_all_topics');
        $leaderboardUrl = function_exists('route') ? route('leaderboard.index') : url('/leaderboard');

        $formatInitials = static function (string $name): string {
            $clean = trim((string)preg_replace('/^@/', '', $name));
            if ($clean === '') {
                return '??';
            }
            $converted = strtr($clean, ['i' => 'İ', 'ı' => 'I']);
            return mb_strtoupper(mb_substr($converted, 0, 2, 'UTF-8'), 'UTF-8');
        };

        $html = "<div class='card mb-6 overflow-hidden'>";
        $html .= "<div class='card-header flex items-center justify-between p-4 border-b border-border'>";
        $html .= "<div class='flex items-center gap-2.5'>";
        $html .= "<i class='fa-solid fa-trophy text-primary'></i>";
        $html .= "<h3 class='font-bold text-sm text-heading m-0'>{$title}</h3>";
        $html .= "</div>";
        $html .= "<a href='{$leaderboardUrl}' class='text-xs text-muted hover:text-primary transition-colors flex items-center gap-1'>";
        $html .= "<span>{$viewAllLabel}</span>";
        $html .= "</a>";
        $html .= "</div>";

        if (empty($leaderboard)) {
            $noResults = (string)__('gamification.leaderboard.no_results');
            $html .= "<div class='p-6 text-center text-muted text-sm'>{$noResults}</div>";
            $html .= "</div>";
            return $html;
        }

        if ($showPodium && count($leaderboard) >= 3) {
            $topThree = array_slice($leaderboard, 0, 3);
            $html .= "<div class='grid grid-cols-3 gap-2 p-3 bg-surface/50 border-b border-border text-center'>";
            $podiumIndices = [1, 0, 2];
            foreach ($podiumIndices as $idx) {
                if (!isset($topThree[$idx])) {
                    continue;
                }
                $item = $topThree[$idx];
                $uName = htmlspecialchars((string)($item['username'] ?? ''));
                $uPts = number_format((int)($item['reputation'] ?? 0));
                $uRank = (int)($item['rank'] ?? ($idx + 1));
                $uInitials = htmlspecialchars($formatInitials((string)($item['username'] ?? '')));
                $crownClass = $uRank === 1 ? 'text-warning' : ($uRank === 2 ? 'text-muted' : 'text-amber-700');
                $html .= "<div class='flex flex-col items-center p-2 rounded-lg bg-surface border border-border/50'>";
                $html .= "<div class='text-sm mb-1 {$crownClass}'><i class='fa-solid fa-crown'></i></div>";
                $html .= "<div class='w-8 h-8 rounded-full bg-surface-hover flex items-center justify-center font-bold text-xs mb-1'>{$uInitials}</div>";
                $html .= "<div class='text-xs font-semibold truncate max-w-full'>{$uName}</div>";
                $html .= "<div class='text-[10px] font-mono text-muted'>{$uPts} {$pointsLabel}</div>";
                $html .= "</div>";
            }
            $html .= "</div>";
        }

        $html .= "<ul class='divide-y divide-border m-0 p-0 list-none'>";
        foreach ($leaderboard as $index => $row) {
            $rank = (int)($row['rank'] ?? ($index + 1));
            $name = htmlspecialchars((string)($row['username'] ?? ''));
            $pts = number_format((int)($row['reputation'] ?? 0));
            $titleBadge = (string)($row['rank_title'] ?? '');
            $userId = (int)($row['user_id'] ?? 0);
            $initials = htmlspecialchars($formatInitials((string)($row['username'] ?? '')));
            $isAnonymous = !empty($row['is_anonymous']);
            $profileUrl = function_exists('route')
                ? route('user.profile', ['username' => $row['username'] ?? '', 'id' => (string)$userId])
                : url('/u/' . rawurlencode((string)($row['username'] ?? '')));

            $rankBadge = $rank <= 3
                ? "<span class='leaderboard-rank-medal leaderboard-rank-medal--{$rank}'>{$rank}</span>"
                : "<span class='text-muted font-mono font-bold text-xs w-6 text-center'>{$rank}</span>";

            $html .= "<li class='flex items-center justify-between p-3 hover:bg-surface-hover transition-colors'>";
            $html .= "<div class='flex items-center gap-3 min-w-0'>";
            $html .= $rankBadge;
            $html .= "<div class='w-7 h-7 rounded-lg bg-surface-hover border border-border flex items-center justify-center text-xs font-bold shrink-0'>{$initials}</div>";
            $html .= "<div class='min-w-0 flex items-center gap-1.5'>";
            if ($isAnonymous) {
                $html .= "<span class='text-muted text-xs font-medium truncate'>{$name}</span>";
            } else {
                $html .= "<a href='{$profileUrl}' class='text-xs font-medium text-heading hover:text-primary transition-colors truncate'>{$name}</a>";
            }
            if ($titleBadge !== '') {
                $html .= "<span class='leaderboard-badge text-[10px] hidden sm:inline-flex'>" . htmlspecialchars($titleBadge) . "</span>";
            }
            $html .= "</div>";
            $html .= "</div>";

            $html .= "<div class='flex items-center gap-1 font-mono font-bold text-xs text-primary shrink-0'>";
            $html .= "<i class='fa-solid fa-coins text-warning text-[10px]'></i>";
            $html .= "<span>{$pts}</span>";
            $html .= "</div>";
            $html .= "</li>";
        }
        $html .= "</ul>";
        $html .= "</div>";

        return $html;
    }
}
