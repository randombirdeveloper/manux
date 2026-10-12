<?php

declare(strict_types=1);

use App\Core\FileLoader;
use App\Modules\Forum\Application\Presenter\ForumStatsPresenter;
use App\Modules\Forum\Application\Query\ForumStatsResultDto;

$forumStats = $forumStats ?? ($stats ?? []);
if (!is_array($forumStats) || $forumStats === []) {
    $forumStats = \App\View\Components\Forum\ForumStatsComponent::getGlobalStats();
}

$dto = new ForumStatsResultDto(
    threadsCount: (int)($forumStats['threads'] ?? ($forumStats['threads_count'] ?? ($forumStats['total_threads'] ?? 0))),
    postsCount: (int)($forumStats['posts'] ?? ($forumStats['posts_count'] ?? ($forumStats['total_posts'] ?? 0))),
    membersCount: (int)($forumStats['members'] ?? ($forumStats['members_count'] ?? ($forumStats['total_users'] ?? 0))),
    latestMemberName: (string)($forumStats['latest_member'] ?? '')
);

$grid = ForumStatsPresenter::present($dto, variant: 'forum', columns: 4);
?>
<section class="site-statistics-section" id="forum-statistics" aria-label="<?= sanitize((string)__('theme.sidebar.statistics')) ?>">
    <div class="site-container">
        <div class="statistics-shell">
            <div class="statistics-header">
                <h2 class="statistics-header__title">
                    <span class="statistics-header__icon">
                        <i class="fa-solid fa-chart-pie" aria-hidden="true"></i>
                    </span>
                    <span data-i18n-key="theme.sidebar.statistics"><?= sanitize((string)__('theme.sidebar.statistics')) ?></span>
                </h2>
            </div>

            <?php FileLoader::include(dirname(__DIR__) . '/components/metrics/metric-grid.php', ['grid' => $grid]); ?>
        </div>
    </div>
</section>
