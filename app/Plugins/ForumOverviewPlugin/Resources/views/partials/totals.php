<?php

declare(strict_types=1);

$totals = is_array($totalsData ?? null) ? $totalsData : [];
$totalTopics = (int)($totals['total_topics'] ?? 0);
$totalPosts = (int)($totals['total_posts'] ?? 0);
$totalMembers = (int)($totals['total_members'] ?? 0);
$onlineCount = (int)($totals['online_members_count'] ?? 0);
$latestMember = is_array($totals['latest_member'] ?? null) ? $totals['latest_member'] : null;
$showAvatar = $settings->shouldShowAvatarForBlock('forum_totals');
?>
<div class="overview-totals-grid grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
    <div class="p-4 rounded-xl bg-dark-surface/50 border border-white/5 flex flex-col justify-between space-y-2">
        <div class="flex items-center justify-between text-dark-muted">
            <span class="text-xs font-medium"><?= htmlspecialchars(__('plugins.forum_overview.totals.topics')) ?></span>
            <span class="w-6 h-6 rounded-md bg-brand-600/10 text-brand-400 flex items-center justify-center text-xs">
                <i class="fa-solid fa-comments"></i>
            </span>
        </div>
        <div class="text-xl font-bold text-white font-mono">
            <?= number_format($totalTopics) ?>
        </div>
    </div>

    <div class="p-4 rounded-xl bg-dark-surface/50 border border-white/5 flex flex-col justify-between space-y-2">
        <div class="flex items-center justify-between text-dark-muted">
            <span class="text-xs font-medium"><?= htmlspecialchars(__('plugins.forum_overview.totals.posts')) ?></span>
            <span class="w-6 h-6 rounded-md bg-indigo-500/10 text-indigo-400 flex items-center justify-center text-xs">
                <i class="fa-solid fa-message"></i>
            </span>
        </div>
        <div class="text-xl font-bold text-white font-mono">
            <?= number_format($totalPosts) ?>
        </div>
    </div>

    <div class="p-4 rounded-xl bg-dark-surface/50 border border-white/5 flex flex-col justify-between space-y-2">
        <div class="flex items-center justify-between text-dark-muted">
            <span class="text-xs font-medium"><?= htmlspecialchars(__('plugins.forum_overview.totals.members')) ?></span>
            <span class="w-6 h-6 rounded-md bg-purple-500/10 text-purple-400 flex items-center justify-center text-xs">
                <i class="fa-solid fa-users"></i>
            </span>
        </div>
        <div class="text-xl font-bold text-white font-mono">
            <?= number_format($totalMembers) ?>
        </div>
    </div>

    <div class="p-4 rounded-xl bg-dark-surface/50 border border-white/5 flex flex-col justify-between space-y-2">
        <div class="flex items-center justify-between text-dark-muted">
            <span class="text-xs font-medium"><?= htmlspecialchars(__('plugins.forum_overview.totals.online')) ?></span>
            <span class="w-6 h-6 rounded-md bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-xs">
                <i class="fa-solid fa-signal"></i>
            </span>
        </div>
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
            <span class="text-xl font-bold text-white font-mono"><?= number_format($onlineCount) ?></span>
        </div>
    </div>

    <div class="p-4 rounded-xl bg-dark-surface/50 border border-white/5 flex flex-col justify-between space-y-2 col-span-2 sm:col-span-1">
        <div class="flex items-center justify-between text-dark-muted">
            <span class="text-xs font-medium"><?= htmlspecialchars(__('plugins.forum_overview.totals.latest_member')) ?></span>
            <span class="w-6 h-6 rounded-md bg-amber-500/10 text-amber-400 flex items-center justify-center text-xs">
                <i class="fa-solid fa-user-plus"></i>
            </span>
        </div>
        <div class="min-w-0">
            <?php if ($latestMember !== null && !empty($latestMember['username'])): ?>
                <?php
                $latestId = (int)($latestMember['id'] ?? 0);
                $latestName = (string)$latestMember['username'];
                $latestUrl = function_exists('site_url') ? site_url('/user/' . $latestId) : '/user/' . $latestId;
                ?>
                <div class="flex items-center gap-2">
                    <?php if ($showAvatar): ?>
                        <div class="shrink-0">
                            <?= $avatarProvider->getAvatar($latestId, $latestName, 'xs') ?>
                        </div>
                    <?php endif; ?>
                    <a href="<?= htmlspecialchars($latestUrl) ?>" class="text-sm font-semibold text-white hover:text-brand-400 transition-colors truncate no-underline">
                        <?= htmlspecialchars($latestName) ?>
                    </a>
                </div>
            <?php else: ?>
                <span class="text-xs text-dark-muted">
                    <?= htmlspecialchars(__('plugins.forum_overview.totals.no_member_yet')) ?>
                </span>
            <?php endif; ?>
        </div>
    </div>
</div>
