<?php

declare(strict_types=1);

$threadId = (int)($row['thread_id'] ?? 0);
$postId = (int)($row['id'] ?? 0);
$postUrl = (function_exists('route') ? route('threads.show', ['id' => $threadId]) : (function_exists('site_url') ? site_url('/threads/' . $threadId) : '/threads/' . $threadId)) . '#post-' . $postId;
$showAvatar = $settings->shouldShowAvatarForBlock($blockKey ?? 'recent_replies');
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
        <div class="overview-item__identity overview-item__identity--start">
            <?php if ($showAvatar): ?>
                <div class="overview-avatar-wrap">
                    <?= $avatarProvider->getAvatar($userId, $displayUsername, $settings->avatarSize) ?>
                </div>
            <?php endif; ?>

            <div class="overview-item__content">
            <h4 class="overview-item__title">
                <a href="<?= htmlspecialchars($postUrl) ?>">
                    <?= htmlspecialchars(html_entity_decode((string)($row['thread_title'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            </h4>

            <?php if ($settings->showExcerpt && !empty($row['excerpt'])): ?>
                <p class="overview-item__excerpt">
                    <?= htmlspecialchars(html_entity_decode((string)$row['excerpt'], ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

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
</div>
