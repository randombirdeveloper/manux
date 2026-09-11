<?php

declare(strict_types=1);

$leaderboard = $leaderboard ?? [];
$period = (string)($period ?? 'all_time');
$sort = (string)($sort ?? 'reputation');
$leaderboardBaseUrl = function_exists('route') ? route('leaderboard.index') : url('/leaderboard');
$topThree = array_slice($leaderboard, 0, 3);
$formatTurkishInitials = static function (string $name): string {
    $clean = trim((string)preg_replace('/^@/', '', $name));
    if ($clean === '') {
        return '??';
    }
    $converted = strtr($clean, ['i' => 'İ', 'ı' => 'I']);
    return mb_strtoupper(mb_substr($converted, 0, 2, 'UTF-8'), 'UTF-8');
};
?>
<div class="site-container py-6" id="leaderboard-app" data-initial-period="<?= htmlspecialchars($period) ?>" data-initial-sort="<?= htmlspecialchars($sort) ?>" data-i18n="<?= htmlspecialchars((string)json_encode([
    'points' => __('gamification.leaderboard.points'),
    'threads' => __('gamification.leaderboard.threads'),
    'posts' => __('gamification.leaderboard.posts'),
    'member' => __('gamification.leaderboard.member'),
    'rank' => __('gamification.leaderboard.rank'),
    'anonymous_user' => __('gamification.leaderboard.anonymous_user'),
    'no_results' => __('gamification.leaderboard.no_results'),
    'sort_active' => __('gamification.leaderboard.sort_active'),
    'sort_posts' => __('gamification.leaderboard.sort_posts'),
    'sort_threads' => __('gamification.leaderboard.sort_threads'),
    'rank_1_badge' => __('gamification.leaderboard.rank_1_badge'),
    'rank_2_badge' => __('gamification.leaderboard.rank_2_badge'),
    'rank_3_badge' => __('gamification.leaderboard.rank_3_badge'),
], JSON_UNESCAPED_UNICODE)) ?>">
    <div class="leaderboard-header">
        <div class="leaderboard-header__title-wrap">
            <div class="leaderboard-header__icon">
                <i class="fa-solid fa-trophy"></i>
            </div>
            <h1 class="leaderboard-header__title"><?= htmlspecialchars(__('gamification.leaderboard.title')) ?></h1>
        </div>
    </div>

    <div class="leaderboard-toolbar">
        <div class="leaderboard-toolbar__periods" role="tablist">
            <a href="<?= htmlspecialchars($leaderboardBaseUrl . '?period=all_time&sort=' . $sort) ?>" data-period="all_time" class="leaderboard-filter-btn <?= $period === 'all_time' ? 'leaderboard-filter-btn--active' : '' ?>">
                <i class="fa-solid fa-clock-rotate-left"></i>
                <span><?= htmlspecialchars(__('gamification.leaderboard.all_time')) ?></span>
            </a>
            <a href="<?= htmlspecialchars($leaderboardBaseUrl . '?period=monthly&sort=' . $sort) ?>" data-period="monthly" class="leaderboard-filter-btn <?= $period === 'monthly' ? 'leaderboard-filter-btn--active' : '' ?>">
                <i class="fa-solid fa-calendar"></i>
                <span><?= htmlspecialchars(__('gamification.leaderboard.monthly')) ?></span>
            </a>
            <a href="<?= htmlspecialchars($leaderboardBaseUrl . '?period=weekly&sort=' . $sort) ?>" data-period="weekly" class="leaderboard-filter-btn <?= $period === 'weekly' ? 'leaderboard-filter-btn--active' : '' ?>">
                <i class="fa-solid fa-calendar-week"></i>
                <span><?= htmlspecialchars(__('gamification.leaderboard.weekly')) ?></span>
            </a>
        </div>

        <div class="leaderboard-toolbar__criteria">
            <span class="leaderboard-toolbar__label">
                <i class="fa-solid fa-arrow-down-wide-short"></i>
                <span><?= htmlspecialchars(__('gamification.leaderboard.sort_criteria')) ?>:</span>
            </span>
            <div class="leaderboard-toolbar__sorts">
                <a href="<?= htmlspecialchars($leaderboardBaseUrl . '?period=' . $period . '&sort=reputation') ?>" data-sort="reputation" class="leaderboard-sort-btn <?= $sort === 'reputation' ? 'leaderboard-sort-btn--active' : '' ?>">
                    <i class="fa-solid fa-fire text-amber-500"></i>
                    <span><?= htmlspecialchars(__('gamification.leaderboard.sort_active')) ?></span>
                </a>
                <a href="<?= htmlspecialchars($leaderboardBaseUrl . '?period=' . $period . '&sort=posts') ?>" data-sort="posts" class="leaderboard-sort-btn <?= $sort === 'posts' ? 'leaderboard-sort-btn--active' : '' ?>">
                    <i class="fa-solid fa-comments text-cyan-500"></i>
                    <span><?= htmlspecialchars(__('gamification.leaderboard.sort_posts')) ?></span>
                </a>
                <a href="<?= htmlspecialchars($leaderboardBaseUrl . '?period=' . $period . '&sort=threads') ?>" data-sort="threads" class="leaderboard-sort-btn <?= $sort === 'threads' ? 'leaderboard-sort-btn--active' : '' ?>">
                    <i class="fa-solid fa-file-lines text-emerald-500"></i>
                    <span><?= htmlspecialchars(__('gamification.leaderboard.sort_threads')) ?></span>
                </a>
            </div>
        </div>
    </div>

    <div id="leaderboard-content" class="leaderboard-content">
        <?php if (empty($leaderboard)): ?>
            <div class="card p-12 text-center text-muted">
                <i class="fa-solid fa-trophy text-3xl mb-3 block text-dim"></i>
                <p class="text-sm m-0"><?= htmlspecialchars(__('gamification.leaderboard.no_results')) ?></p>
            </div>
        <?php else: ?>
            <?php if (!empty($topThree)): ?>
                <div class="leaderboard-podium">
                    <?php
                    $podiumOrder = [];
                    if (isset($topThree[1])) {
                        $podiumOrder[] = [
                            'data' => $topThree[1],
                            'rank' => 2,
                            'class' => 'podium-card--second',
                            'medal_class' => 'podium-medal--second',
                            'icon' => 'fa-medal',
                            'badge' => __('gamification.leaderboard.rank_2_badge'),
                        ];
                    }
                    if (isset($topThree[0])) {
                        $podiumOrder[] = [
                            'data' => $topThree[0],
                            'rank' => 1,
                            'class' => 'podium-card--first',
                            'medal_class' => 'podium-medal--first',
                            'icon' => 'fa-crown',
                            'badge' => __('gamification.leaderboard.rank_1_badge'),
                        ];
                    }
                    if (isset($topThree[2])) {
                        $podiumOrder[] = [
                            'data' => $topThree[2],
                            'rank' => 3,
                            'class' => 'podium-card--third',
                            'medal_class' => 'podium-medal--third',
                            'icon' => 'fa-award',
                            'badge' => __('gamification.leaderboard.rank_3_badge'),
                        ];
                    }
                    ?>
                    <?php foreach ($podiumOrder as $p): ?>
                        <?php
                        $pData = $p['data'];
                        $pUsername = (string)($pData['username'] ?? '');
                        $pUserId = (int)($pData['user_id'] ?? 0);
                        $pRep = (int)($pData['reputation'] ?? 0);
                        $pThreads = (int)($pData['threads_count'] ?? 0);
                        $pPosts = (int)($pData['posts_count'] ?? 0);
                        $pRankTitle = (string)($pData['rank_title'] ?? '');
                        $pInitials = $formatTurkishInitials($pUsername !== '' ? $pUsername : 'M');
                        $pProfileUrl = function_exists('route') ? route('user.profile', ['username' => $pUsername, 'id' => (string)$pUserId]) : url('/u/' . rawurlencode($pUsername));
                        $isAnon = !empty($pData['is_anonymous']);
                        ?>
                        <div class="podium-card <?= $p['class'] ?>">
                            <div class="podium-medal <?= $p['medal_class'] ?>">
                                <i class="fa-solid <?= $p['icon'] ?>"></i>
                                <span><?= htmlspecialchars($p['badge']) ?></span>
                            </div>
                            <div class="leaderboard-podium__avatar">
                                <?= htmlspecialchars($pInitials) ?>
                            </div>
                            <?php if ($isAnon): ?>
                                <span class="leaderboard-podium__name"><?= htmlspecialchars($pUsername) ?></span>
                            <?php else: ?>
                                <a href="<?= htmlspecialchars($pProfileUrl) ?>" class="leaderboard-podium__name">
                                    <?= htmlspecialchars($pUsername) ?>
                                </a>
                            <?php endif; ?>

                            <?php if ($pRankTitle !== ''): ?>
                                <span class="leaderboard-badge"><?= htmlspecialchars($pRankTitle) ?></span>
                            <?php endif; ?>

                            <div class="leaderboard-podium__points">
                                <?php if ($sort === 'posts'): ?>
                                    <i class="fa-solid fa-comments text-cyan-500"></i>
                                    <span><?= number_format($pPosts) ?></span>
                                    <span><?= htmlspecialchars(__('gamification.leaderboard.posts')) ?></span>
                                <?php elseif ($sort === 'threads'): ?>
                                    <i class="fa-solid fa-file-lines text-emerald-500"></i>
                                    <span><?= number_format($pThreads) ?></span>
                                    <span><?= htmlspecialchars(__('gamification.leaderboard.threads')) ?></span>
                                <?php else: ?>
                                    <i class="fa-solid fa-coins text-warning"></i>
                                    <span><?= number_format($pRep) ?></span>
                                    <span><?= htmlspecialchars(__('gamification.leaderboard.points')) ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="leaderboard-podium__stats">
                                <span><i class="fa-solid fa-file-lines text-dim"></i> <?= number_format($pThreads) ?> <?= htmlspecialchars(__('gamification.leaderboard.threads')) ?></span>
                                <span><i class="fa-solid fa-comments text-dim"></i> <?= number_format($pPosts) ?> <?= htmlspecialchars(__('gamification.leaderboard.posts')) ?></span>
                                <?php if ($sort !== 'reputation'): ?>
                                    <span><i class="fa-solid fa-coins text-warning"></i> <?= number_format($pRep) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="card overflow-hidden">
                <div class="overflow-x-auto">
                <table class="table leaderboard-table m-0">
                    <thead>
                        <tr>
                            <th class="text-center w-16"><?= htmlspecialchars(__('gamification.leaderboard.rank')) ?></th>
                            <th><?= htmlspecialchars(__('gamification.leaderboard.member')) ?></th>
                            <th class="leaderboard-col--stat <?= $sort === 'threads' ? 'leaderboard-col--active' : '' ?>"><?= htmlspecialchars(__('gamification.leaderboard.threads')) ?></th>
                            <th class="leaderboard-col--stat <?= $sort === 'posts' ? 'leaderboard-col--active' : '' ?>"><?= htmlspecialchars(__('gamification.leaderboard.posts')) ?></th>
                            <th class="text-right <?= $sort === 'reputation' ? 'leaderboard-col--active' : '' ?>"><?= htmlspecialchars(__('gamification.leaderboard.points')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($leaderboard as $index => $entry): ?>
                            <?php
                            $rank = (int)($entry['rank'] ?? ($index + 1));
                            $uName = (string)($entry['username'] ?? '');
                            $uId = (int)($entry['user_id'] ?? 0);
                            $uRep = (int)($entry['reputation'] ?? 0);
                            $uThreads = (int)($entry['threads_count'] ?? 0);
                            $uPosts = (int)($entry['posts_count'] ?? 0);
                            $uRankTitle = (string)($entry['rank_title'] ?? '');
                            $uInitials = $formatTurkishInitials($uName !== '' ? $uName : 'M');
                            $uProfileUrl = function_exists('route') ? route('user.profile', ['username' => $uName, 'id' => (string)$uId]) : url('/u/' . rawurlencode($uName));
                            $isAnonymous = !empty($entry['is_anonymous']);
                            ?>
                            <tr class="<?= $isAnonymous ? 'opacity-70' : '' ?>">
                                <td class="text-center font-bold font-mono">
                                    <?php if ($rank <= 3): ?>
                                        <span class="leaderboard-rank-medal leaderboard-rank-medal--<?= $rank ?>"><?= $rank ?></span>
                                    <?php else: ?>
                                        <span class="text-muted"><?= $rank ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="leaderboard-row__member">
                                        <div class="leaderboard-row__avatar">
                                            <?= htmlspecialchars($uInitials) ?>
                                        </div>
                                        <div class="leaderboard-row__info">
                                            <?php if ($isAnonymous): ?>
                                                <span class="text-muted font-semibold"><?= htmlspecialchars($uName) ?></span>
                                            <?php else: ?>
                                                <a href="<?= htmlspecialchars($uProfileUrl) ?>" class="font-semibold hover:text-primary transition-colors">
                                                    <?= htmlspecialchars($uName) ?>
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($uRankTitle !== ''): ?>
                                                <span class="leaderboard-badge"><?= htmlspecialchars($uRankTitle) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="leaderboard-col--stat <?= $sort === 'threads' ? 'leaderboard-cell--active' : '' ?>"><?= number_format($uThreads) ?></td>
                                <td class="leaderboard-col--stat <?= $sort === 'posts' ? 'leaderboard-cell--active' : '' ?>"><?= number_format($uPosts) ?></td>
                                <td class="text-right font-mono font-bold <?= $sort === 'reputation' ? 'text-primary' : 'text-muted' ?>"><?= number_format($uRep) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<script src="<?= htmlspecialchars(theme_asset('js/leaderboard.js')) ?>" defer></script>
