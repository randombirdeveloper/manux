<?php

declare(strict_types=1);

$threadId = (int)($row['id'] ?? 0);
$threadUrl = thread_url($row, [], null, $locale ?? null);
$showAvatar = $settings->shouldShowAvatarForBlock($blockKey ?? 'recent_topics');
$dateStr = !empty($row['created_at']) ? format_localized_date((string)$row['created_at'], $locale ?? null) : '';
$userId = (int)($row['user_id'] ?? 0);
$rawAuthor = trim((string)($row['author_name'] ?? ''));
$rawUser = trim((string)($row['username'] ?? ''));
$displayUsername = $rawAuthor !== '' ? $rawAuthor : ($rawUser !== '' ? $rawUser : (string)__('threads.anonymous_author', [], $locale ?? null));
$usernameParam = $rawUser !== '' ? $rawUser : ($rawAuthor !== '' ? $rawAuthor : 'user');
$userUrl = ($userId > 0)
    ? (function_exists('route')
        ? route('user.profile', ['username' => $usernameParam, 'id' => (string)$userId], $locale ?? null)
        : ('/u/' . \App\Services\UserSlugService::generate($usernameParam, $userId)))
    : '';
$catId = (int)($row['category_id'] ?? 0);
$catSlug = trim((string)($row['category_slug'] ?? ''));
$catSlugParam = $catSlug !== '' ? $catSlug : (string)$catId;
$catUrl = route('categories.show', ['slug' => $catSlugParam, 'id' => (string)$catId], $locale ?? null);
?>
<div class="overview-item<?= $showAvatar ? '' : ' overview-item--no-avatar' ?>">
    <div class="overview-item__primary">
        <div class="overview-item__identity">
            <?php if ($showAvatar): ?>
                <div class="overview-avatar-wrap">
                    <?php if ($userUrl !== ''): ?>
                        <a href="<?= sanitize($userUrl) ?>" class="overview-avatar-link" title="<?= htmlspecialchars($displayUsername) ?>">
                            <?= $avatarProvider->getAvatar($userId, $displayUsername, $settings->avatarSize) ?>
                        </a>
                    <?php else: ?>
                        <?= $avatarProvider->getAvatar($userId, $displayUsername, $settings->avatarSize) ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="overview-item__content">
                <h4 class="overview-item__title">
                    <a href="<?= sanitize($threadUrl) ?>">
                        <?= htmlspecialchars(localized_value((string)($row['title'] ?? ''), $locale ?? null), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </h4>

                <div class="overview-item__meta">
                <?php if ($settings->showAuthor): ?>
                    <span class="overview-item__meta-entry">
                        <span class="overview-item__meta-label sr-only"><?= htmlspecialchars((string)__('plugins.forum_overview.ui.by', [], $locale ?? null)) ?></span>
                        <?php if ($userUrl !== ''): ?>
                            <a href="<?= sanitize($userUrl) ?>" class="overview-item__author"><?= htmlspecialchars($displayUsername) ?></a>
                        <?php else: ?>
                            <span class="overview-item__author"><?= htmlspecialchars($displayUsername) ?></span>
                        <?php endif; ?>
                    </span>
                <?php endif; ?>

                <?php if ($settings->showCategory && !empty($row['category_name'])): ?>
                    <span class="overview-item__meta-separator">·</span>
                    <span class="overview-item__meta-entry">
                        <span class="overview-item__meta-label sr-only"><?= htmlspecialchars((string)__('plugins.forum_overview.ui.in', [], $locale ?? null)) ?></span>
                        <a href="<?= sanitize($catUrl) ?>" class="overview-item__category">
                            <?php if (!empty($settings->showIcons) && !empty($row['category_icon'])): ?>
                                <i class="<?= htmlspecialchars(normalize_fa_icon((string)$row['category_icon'], 'fa-folder')) ?>"></i>
                            <?php endif; ?>
                            <span><?= htmlspecialchars(localized_value((string)$row['category_name'], $locale ?? null)) ?></span>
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
            <span class="overview-item__metric overview-item__metric--replies" title="<?= htmlspecialchars((string)__('plugins.forum_overview.ui.replies', [], $locale ?? null)) ?>">
                <i class="fa-regular fa-comment"></i>
                <span class="overview-item__metric-value"><?= (int)($row['reply_count'] ?? 0) ?></span>
            </span>
        <?php endif; ?>

        <?php if ($settings->showViews): ?>
            <span class="overview-item__metric overview-item__metric--views" title="<?= htmlspecialchars((string)__('plugins.forum_overview.ui.views', [], $locale ?? null)) ?>">
                <i class="fa-regular fa-eye"></i>
                <span class="overview-item__metric-value"><?= (int)($row['views'] ?? 0) ?></span>
            </span>
        <?php endif; ?>
    </div>
</div>
