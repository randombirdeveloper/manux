<?php

declare(strict_types=1);

$forumStats = $forumStats ?? ($stats ?? []);

$statThreads = (int)($forumStats['threads'] ?? 0);
$statPosts = (int)($forumStats['posts'] ?? 0);
$statMembers = (int)($forumStats['members'] ?? 0);
$latestMemberName = (string)($forumStats['latest_member'] ?? '');
?>
<section class="site-statistics-section my-6" id="forum-statistics" aria-label="<?= htmlspecialchars((string)__('theme.sidebar.statistics')) ?>">
    <div class="site-container">
        <div class="statistics-shell bg-dark-surface/60 backdrop-blur-md rounded-2xl border border-dark-border p-6 shadow-xl space-y-5">
            <div class="statistics-header flex items-center justify-between gap-4 pb-4 border-b border-white/5">
                <h2 class="text-lg font-bold text-white tracking-tight flex items-center gap-2.5 m-0">
                    <span class="w-8 h-8 rounded-lg bg-brand-600/10 border border-white/10 flex items-center justify-center text-brand-500 text-sm">
                        <i class="fa-solid fa-chart-pie text-brand-500"></i>
                    </span>
                    <span><?= htmlspecialchars((string)__('theme.sidebar.statistics')) ?></span>
                </h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="stat-metric-card group flex items-center gap-3.5 p-4 rounded-xl bg-dark-surface/40 hover:bg-dark-elevated/60 border border-white/5 hover:border-white/10 transition-all duration-200">
                    <div class="stat-metric-icon w-11 h-11 rounded-xl bg-brand-600/10 border border-white/10 flex items-center justify-center text-brand-500 text-base shrink-0 group-hover:scale-105 group-hover:bg-brand-600 group-hover:text-white transition-all duration-200">
                        <i class="fa-solid fa-layer-group"></i>
                    </div>
                    <div class="stat-metric-content min-w-0 flex-1 space-y-0.5">
                        <div class="stat-metric-value text-2xl font-bold text-white font-mono"><?= number_format($statThreads) ?></div>
                        <div class="stat-metric-label text-xs font-semibold uppercase tracking-wider text-dark-muted"><?= htmlspecialchars((string)__('admin.nav.topics')) ?></div>
                        <div class="stat-metric-desc text-[11px] text-dark-muted/60 truncate"><?= htmlspecialchars((string)__('theme.sidebar.latest_activity')) ?></div>
                    </div>
                </div>

                <div class="stat-metric-card group flex items-center gap-3.5 p-4 rounded-xl bg-dark-surface/40 hover:bg-dark-elevated/60 border border-white/5 hover:border-white/10 transition-all duration-200">
                    <div class="stat-metric-icon w-11 h-11 rounded-xl bg-brand-600/10 border border-white/10 flex items-center justify-center text-brand-500 text-base shrink-0 group-hover:scale-105 group-hover:bg-brand-600 group-hover:text-white transition-all duration-200">
                        <i class="fa-solid fa-comments"></i>
                    </div>
                    <div class="stat-metric-content min-w-0 flex-1 space-y-0.5">
                        <div class="stat-metric-value text-2xl font-bold text-white font-mono"><?= number_format($statPosts) ?></div>
                        <div class="stat-metric-label text-xs font-semibold uppercase tracking-wider text-dark-muted"><?= htmlspecialchars((string)__('admin.analytics.posts')) ?></div>
                        <div class="stat-metric-desc text-[11px] text-dark-muted/60 truncate"><?= htmlspecialchars((string)__('messages.replies')) ?></div>
                    </div>
                </div>

                <div class="stat-metric-card group flex items-center gap-3.5 p-4 rounded-xl bg-dark-surface/40 hover:bg-dark-elevated/60 border border-white/5 hover:border-white/10 transition-all duration-200">
                    <div class="stat-metric-icon w-11 h-11 rounded-xl bg-brand-600/10 border border-white/10 flex items-center justify-center text-brand-500 text-base shrink-0 group-hover:scale-105 group-hover:bg-brand-600 group-hover:text-white transition-all duration-200">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div class="stat-metric-content min-w-0 flex-1 space-y-0.5">
                        <div class="stat-metric-value text-2xl font-bold text-white font-mono"><?= number_format($statMembers) ?></div>
                        <div class="stat-metric-label text-xs font-semibold uppercase tracking-wider text-dark-muted"><?= htmlspecialchars((string)__('admin.nav.members')) ?></div>
                        <div class="stat-metric-desc text-[11px] text-dark-muted/60 truncate"><?= htmlspecialchars((string)__('theme.sidebar.online_members')) ?></div>
                    </div>
                </div>

                <div class="stat-metric-card group flex items-center gap-3.5 p-4 rounded-xl bg-dark-surface/40 hover:bg-dark-elevated/60 border border-white/5 hover:border-white/10 transition-all duration-200">
                    <div class="stat-metric-icon w-11 h-11 rounded-xl bg-brand-600/10 border border-white/10 flex items-center justify-center text-brand-500 text-base shrink-0 group-hover:scale-105 group-hover:bg-brand-600 group-hover:text-white transition-all duration-200">
                        <i class="fa-solid fa-user-plus"></i>
                    </div>
                    <div class="stat-metric-content min-w-0 flex-1 space-y-0.5">
                        <div class="stat-metric-value text-xl font-bold text-white font-mono truncate" title="<?= htmlspecialchars($latestMemberName !== '' ? $latestMemberName : '-') ?>">
                            <?= htmlspecialchars($latestMemberName !== '' ? $latestMemberName : '-') ?>
                        </div>
                        <div class="stat-metric-label text-xs font-semibold uppercase tracking-wider text-dark-muted"><?= htmlspecialchars((string)__('admin.common.status')) ?></div>
                        <div class="stat-metric-desc flex items-center gap-1.5 text-[11px] text-dark-muted/60 truncate">
                            <span class="relative flex h-2 w-2 shrink-0">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                            </span>
                            <span class="truncate"><?= htmlspecialchars((string)__('theme.sidebar.member_panel')) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
