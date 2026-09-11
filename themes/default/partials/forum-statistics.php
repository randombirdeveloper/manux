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
<section class="site-statistics-section" id="forum-statistics" aria-label="<?= htmlspecialchars((string)__('theme.sidebar.statistics')) ?>">
    <div class="site-container">
        <div class="statistics-shell">
            <div class="statistics-header">
                <h2 class="statistics-header__title">
                    <span class="statistics-header__icon">
                        <i class="fa-solid fa-chart-pie"></i>
                    </span>
                    <span><?= htmlspecialchars((string)__('theme.sidebar.statistics')) ?></span>
                </h2>
            </div>

            <div class="statistics-grid">
                <div class="stat-metric-card">
                    <div class="stat-metric-icon">
                        <i class="fa-solid fa-layer-group"></i>
                    </div>
                    <div class="stat-metric-content">
                        <div class="stat-metric-value"><?= number_format($statThreads) ?></div>
                        <div class="stat-metric-label"><?= htmlspecialchars((string)__('admin.nav.topics')) ?></div>
                    </div>
                </div>

                <div class="stat-metric-card">
                    <div class="stat-metric-icon">
                        <i class="fa-solid fa-comments"></i>
                    </div>
                    <div class="stat-metric-content">
                        <div class="stat-metric-value"><?= number_format($statPosts) ?></div>
                        <div class="stat-metric-label"><?= htmlspecialchars((string)__('admin.analytics.posts')) ?></div>
                    </div>
                </div>

                <div class="stat-metric-card">
                    <div class="stat-metric-icon">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div class="stat-metric-content">
                        <div class="stat-metric-value"><?= number_format($statMembers) ?></div>
                        <div class="stat-metric-label"><?= htmlspecialchars((string)__('admin.nav.members')) ?></div>
                    </div>
                </div>

                <div class="stat-metric-card">
                    <div class="stat-metric-icon">
                        <i class="fa-solid fa-user-plus"></i>
                    </div>
                    <div class="stat-metric-content">
                        <div class="stat-metric-value stat-metric-value--text" title="<?= htmlspecialchars($latestMemberName) ?>">
                            <?= htmlspecialchars($latestMemberName !== '' ? $latestMemberName : '-') ?>
                        </div>
                        <div class="stat-metric-label"><?= htmlspecialchars((string)__('theme.sidebar.latest_member')) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
