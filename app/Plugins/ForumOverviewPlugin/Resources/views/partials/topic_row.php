<?php

declare(strict_types=1);

$threadId = (int)($row['id'] ?? 0);
$threadUrl = function_exists('route') ? route('threads.show', ['id' => $threadId]) : (function_exists('site_url') ? site_url('/threads/' . $threadId) : '/threads/' . $threadId);
$showAvatar = $settings->shouldShowAvatarForBlock($blockKey ?? 'recent_topics');
$dateStr = !empty($row['created_at']) ? format_localized_date((string)$row['created_at'], $locale ?? null) : '';
$userId = (int)($row['user_id'] ?? 0);
$username = trim((string)($row['username'] ?? ''));
$displayUsername = $username !== '' ? $username : (string)__('admin.common.unknown_author');
$catId = (int)($row['category_id'] ?? 0);
$catSlug = (string)($row['category_slug'] ?? ($row['slug'] ?? (string)$catId));
$catUrl = function_exists('route')
    ? route('categories.show', ['slug' => $catSlug, 'id' => (string)$catId])
    : site_url('/category/' . $catSlug);
?>
<div class="overview-item<?= $showAvatar ? '' : ' overview-item--no-avatar' ?>">
    <div class="overview-item__primary">
        <div class="overview-item__identity">
            <?php if ($showAvatar): ?>
                <div class="overview-avatar-wrap">
                    <?= $avatarProvider->getAvatar($userId, $displayUsername, $settings->avatarSize) ?>
                </div>
            <?php endif; ?>

            <div class="overview-item__content">
                <h4 class="overview-item__title">
                    <a href="<?= htmlspecialchars($threadUrl) ?>">
                        <?= htmlspecialchars(html_entity_decode((string)($row['title'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </h4>

                <div class="overview-item__meta">
                <?php if ($settings->showAuthor): ?>
                    <span class="overview-item__meta-entry">
                        <span class="overview-item__meta-label sr-only"><?= htmlspecialchars(__('plugins.forum_overview.ui.by')) ?></span>
                        <span class="overview-item__author"><?= htmlspecialchars($displayUsername) ?></span>
                    </span>
                <?php endif; ?>

                <?php if ($settings->showCategory && !empty($row['category_name'])): ?>
                    <span class="overview-item__meta-separator">·</span>
                    <span class="overview-item__meta-entry">
                        <span class="overview-item__meta-label sr-only"><?= htmlspecialchars(__('plugins.forum_overview.ui.in')) ?></span>
                        <a href="<?= htmlspecialchars($catUrl) ?>" class="overview-item__category">
                            <?php if (!empty($settings->showIcons) && !empty($row['category_icon'])): ?>
                                <i class="<?= htmlspecialchars(normalize_fa_icon((string)$row['category_icon'], 'fa-folder')) ?>"></i>
                            <?php endif; ?>
                            <span><?= htmlspecialchars((string)$row['category_name']) ?></span>
                        </a>
                    </span>
                <?php endif; ?>

                <?php if ($settings->showDate && $dateStr !== ''): ?>
                    <span class="overview-item__meta-separator">·</span>
                    <span><?= htmlspecialchars($dateStr) ?></span>
                <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="overview-item__metrics">
        <?php if ($settings->showReplies): ?>
            <span class="overview-item__metric overview-item__metric--replies" title="<?= htmlspecialchars(__('plugins.forum_overview.ui.replies')) ?>">
                <i class="fa-regular fa-comment"></i>
                <span class="overview-item__metric-value"><?= (int)($row['reply_count'] ?? 0) ?></span>
            </span>
        <?php endif; ?>

        <?php if ($settings->showViews): ?>
            <span class="overview-item__metric overview-item__metric--views" title="<?= htmlspecialchars(__('plugins.forum_overview.ui.views')) ?>">
                <i class="fa-regular fa-eye"></i>
                <span class="overview-item__metric-value"><?= (int)($row['views'] ?? 0) ?></span>
            </span>
        <?php endif; ?>
    </div>
</div>
