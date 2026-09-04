<?php

declare(strict_types=1);

$userId = (int)($row['id'] ?? 0);
$username = (string)($row['username'] ?? '');
$userUrl = function_exists('site_url') ? site_url('/user/' . $userId) : '/user/' . $userId;
$showAvatar = $settings->shouldShowAvatarForBlock($blockKey ?? 'online_members');
$densityPadding = $settings->density->value === 'compact' ? 'py-2 px-3' : 'py-3 px-4';
?>
<div class="overview-item flex items-center justify-between gap-3 <?= $densityPadding ?> rounded-xl bg-dark-surface/40 hover:bg-dark-elevated/60 border border-white/5 hover:border-white/10 transition-all duration-200">
    <div class="flex items-center gap-3 min-w-0 flex-1">
        <?php if ($showAvatar): ?>
            <div class="shrink-0">
                <?= $avatarProvider->getAvatar($userId, $username, $settings->avatarSize) ?>
            </div>
        <?php endif; ?>

        <div class="min-w-0 flex-1">
            <h4 class="text-sm font-semibold text-white truncate m-0">
                <a href="<?= htmlspecialchars($userUrl) ?>" class="hover:text-brand-400 transition-colors no-underline">
                    <?= htmlspecialchars($username) ?>
                </a>
            </h4>
        </div>
    </div>

    <div class="shrink-0">
        <?php if (($blockKey ?? '') === 'online_members'): ?>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 text-xs font-medium">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                <span><?= htmlspecialchars(__('plugins.forum_overview.totals.online')) ?></span>
            </span>
        <?php elseif (($blockKey ?? '') === 'new_members'): ?>
            <?php $dateStr = !empty($row['created_at']) ? date('M j, Y', strtotime((string)$row['created_at'])) : ''; ?>
            <?php if ($dateStr !== ''): ?>
                <span class="text-xs text-dark-muted font-mono">
                    <?= htmlspecialchars($dateStr) ?>
                </span>
            <?php endif; ?>
        <?php elseif (($blockKey ?? '') === 'top_posters'): ?>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/5 border border-white/5 text-xs font-mono text-dark-muted">
                <i class="fa-solid fa-message text-[10px] text-brand-400"></i>
                <span><?= (int)($row['post_count'] ?? 0) ?></span>
                <span class="sr-only sm:not-sr-only"><?= htmlspecialchars(__('plugins.forum_overview.ui.posts_count')) ?></span>
            </span>
        <?php elseif (($blockKey ?? '') === 'highest_reputation_members'): ?>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-500/10 border border-amber-500/20 text-xs font-mono text-amber-400 font-semibold">
                <i class="fa-solid fa-star text-[10px]"></i>
                <span><?= (int)($row['reputation'] ?? 0) ?></span>
                <span class="sr-only sm:not-sr-only"><?= htmlspecialchars(__('plugins.forum_overview.ui.reputation_points')) ?></span>
            </span>
        <?php endif; ?>
    </div>
</div>
