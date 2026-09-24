<?php

declare(strict_types=1);

$forumStats = $forumStats ?? ($stats ?? []);
if (empty($forumStats['threads']) && empty($forumStats['posts']) && empty($forumStats['members'])) {
    $forumStats = \App\View\Components\Forum\ForumStatsComponent::getGlobalStats();
}

$statThreads = (int)($forumStats['threads'] ?? 0);
$statPosts = (int)($forumStats['posts'] ?? 0);
$statMembers = (int)($forumStats['members'] ?? 0);
$latestMemberName = (string)($forumStats['latest_member'] ?? '');
?>
<section class="site-statistics-section" id="forum-statistics" aria-label="<?= sanitize((string)__('theme.sidebar.statistics')) ?>">
    <div class="site-container">
        <div class="statistics-shell">
            <div class="statistics-header">
                <h2 class="statistics-header__title">
                    <span class="statistics-header__icon">
                        <i class="fa-solid fa-chart-pie"></i>
                    </span>
                    <span data-i18n-key="theme.sidebar.statistics"><?= sanitize((string)__('theme.sidebar.statistics')) ?></span>
                </h2>
            </div>

            <div class="statistics-grid">
                <div class="stat-metric-card" data-stat-card="topics">
                    <div class="stat-metric-icon">
                        <i class="fa-solid fa-layer-group"></i>
                    </div>
                    <div class="stat-metric-content">
                        <div class="stat-metric-value"><?= number_format($statThreads) ?></div>
                        <div class="stat-metric-label" data-i18n-key="admin.nav.topics"><?= sanitize((string)__('admin.nav.topics')) ?></div>
                    </div>
                </div>

                <div class="stat-metric-card" data-stat-card="posts">
                    <div class="stat-metric-icon">
                        <i class="fa-solid fa-comments"></i>
                    </div>
                    <div class="stat-metric-content">
                        <div class="stat-metric-value"><?= number_format($statPosts) ?></div>
                        <div class="stat-metric-label" data-i18n-key="admin.analytics.posts"><?= sanitize((string)__('admin.analytics.posts')) ?></div>
                    </div>
                </div>

                <div class="stat-metric-card" data-stat-card="members">
                    <div class="stat-metric-icon">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div class="stat-metric-content">
                        <div class="stat-metric-value"><?= number_format($statMembers) ?></div>
                        <div class="stat-metric-label" data-i18n-key="admin.nav.members"><?= sanitize((string)__('admin.nav.members')) ?></div>
                    </div>
                </div>

                <div class="stat-metric-card" data-stat-card="latest_member">
                    <div class="stat-metric-icon">
                        <i class="fa-solid fa-user-plus"></i>
                    </div>
                    <div class="stat-metric-content">
                        <div class="stat-metric-value stat-metric-value--text" title="<?= sanitize($latestMemberName) ?>">
                            <?= sanitize($latestMemberName !== '' ? $latestMemberName : '-') ?>
                        </div>
                        <div class="stat-metric-label" data-i18n-key="theme.sidebar.latest_member"><?= sanitize((string)__('theme.sidebar.latest_member')) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
