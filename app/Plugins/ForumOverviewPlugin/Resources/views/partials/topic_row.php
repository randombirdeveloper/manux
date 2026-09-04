<?php

declare(strict_types=1);

$threadId = (int)($row['id'] ?? 0);
$threadUrl = function_exists('route') ? route('threads.show', ['id' => $threadId]) : (function_exists('site_url') ? site_url('/threads/' . $threadId) : '/threads/' . $threadId);
$showAvatar = $settings->shouldShowAvatarForBlock($blockKey ?? 'recent_topics');
$densityPadding = $settings->density->value === 'compact' ? 'py-2 px-3' : 'py-3 px-4';
$dateStr = !empty($row['created_at']) ? date('M j, Y', strtotime((string)$row['created_at'])) : '';
$userId = (int)($row['user_id'] ?? 0);
$username = (string)($row['username'] ?? '');
$catId = (int)($row['category_id'] ?? 0);
$catUrl = function_exists('route') ? route('categories.show', ['id' => $catId]) : (function_exists('site_url') ? site_url('/categories/' . $catId) : '/categories/' . $catId);
?>
<div class="overview-item flex items-center justify-between gap-3 <?= $densityPadding ?> rounded-xl bg-dark-surface/40 hover:bg-dark-elevated/60 border border-white/5 hover:border-white/10 transition-all duration-200">
    <div class="flex items-center gap-3 min-w-0 flex-1">
        <?php if ($showAvatar): ?>
            <div class="shrink-0">
                <?= $avatarProvider->getAvatar($userId, $username, $settings->avatarSize) ?>
            </div>
        <?php endif; ?>

        <div class="min-w-0 flex-1 space-y-1">
            <h4 class="text-sm font-semibold text-white truncate m-0">
                <a href="<?= htmlspecialchars($threadUrl) ?>" class="hover:text-brand-400 transition-colors no-underline">
                    <?= htmlspecialchars((string)($row['title'] ?? '')) ?>
                </a>
            </h4>

            <div class="flex items-center gap-2 text-xs text-dark-muted flex-wrap">
                <?php if ($settings->showAuthor && $username !== ''): ?>
                    <span class="inline-flex items-center gap-1">
                        <span><?= htmlspecialchars(__('plugins.forum_overview.ui.by')) ?></span>
                        <span class="font-medium text-white/80"><?= htmlspecialchars($username) ?></span>
                    </span>
                <?php endif; ?>

                <?php if ($settings->showCategory && !empty($row['category_name'])): ?>
                    <span class="text-dark-muted/40">·</span>
                    <span class="inline-flex items-center gap-1">
                        <span><?= htmlspecialchars(__('plugins.forum_overview.ui.in')) ?></span>
                        <a href="<?= htmlspecialchars($catUrl) ?>" class="text-brand-400 hover:text-brand-300 transition-colors no-underline inline-flex items-center gap-1">
                            <?php if (!empty($settings->showIcons) && !empty($row['category_icon'])): ?>
                                <i class="fa-solid <?= htmlspecialchars((string)$row['category_icon']) ?> text-[10px]"></i>
                            <?php endif; ?>
                            <span><?= htmlspecialchars((string)$row['category_name']) ?></span>
                        </a>
                    </span>
                <?php endif; ?>

                <?php if ($settings->showDate && $dateStr !== ''): ?>
                    <span class="text-dark-muted/40">·</span>
                    <span><?= htmlspecialchars($dateStr) ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="flex items-center gap-2 shrink-0">
        <?php if ($settings->showReplies): ?>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/5 border border-white/5 text-xs font-mono text-dark-muted">
                <i class="fa-regular fa-comment text-[10px] text-brand-400"></i>
                <span><?= (int)($row['reply_count'] ?? 0) ?></span>
            </span>
        <?php endif; ?>

        <?php if ($settings->showViews): ?>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/5 border border-white/5 text-xs font-mono text-dark-muted">
                <i class="fa-regular fa-eye text-[10px] text-brand-400"></i>
                <span><?= (int)($row['views'] ?? 0) ?></span>
            </span>
        <?php endif; ?>
    </div>
</div>
