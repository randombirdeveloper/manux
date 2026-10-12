<?php

declare(strict_types=1);

$userId = (int)($row['id'] ?? 0);
$username = trim((string)($row['username'] ?? ''));
$displayUsername = $username !== '' ? $username : (string)__('admin.common.unknown_author', [], $locale ?? null);
$usernameParam = $username !== '' ? $username : 'user';
$userUrl = function_exists('route')
    ? route('user.profile', ['username' => $usernameParam, 'id' => (string)$userId], $locale ?? null)
    : '/user/' . $userId;
$showAvatar = $settings->shouldShowAvatarForBlock($blockKey ?? 'online_members');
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
                <a href="<?= htmlspecialchars($userUrl) ?>">
                    <?= htmlspecialchars($displayUsername) ?>
                </a>
            </h4>
        </div>
      </div>
    </div>

    <div class="overview-item__metrics">
        <?php if (($blockKey ?? '') === 'online_members'): ?>
            <span class="overview-member-status overview-member-status--online">
                <span class="overview-member-status__dot"></span>
                <span><?= htmlspecialchars((string)__('plugins.forum_overview.totals.online', [], $locale ?? null)) ?></span>
            </span>
        <?php elseif (($blockKey ?? '') === 'new_members'): ?>
            <?php $dateStr = !empty($row['created_at']) ? format_localized_date((string)$row['created_at'], $locale ?? null) : ''; ?>
            <?php if ($dateStr !== ''): ?>
                <span class="overview-item__metric">
                    <?= htmlspecialchars($dateStr) ?>
                </span>
            <?php endif; ?>
        <?php elseif (($blockKey ?? '') === 'top_posters'): ?>
            <span class="overview-item__metric">
                <i class="fa-solid fa-message"></i>
                <span><?= (int)($row['post_count'] ?? 0) ?></span>
                <span class="sr-only"><?= htmlspecialchars((string)__('plugins.forum_overview.ui.posts_count', [], $locale ?? null)) ?></span>
            </span>
        <?php elseif (($blockKey ?? '') === 'highest_reputation_members'): ?>
            <span class="overview-item__metric">
                <i class="fa-solid fa-star"></i>
                <span><?= (int)($row['reputation'] ?? 0) ?></span>
                <span class="sr-only"><?= htmlspecialchars((string)__('plugins.forum_overview.ui.reputation_points', [], $locale ?? null)) ?></span>
            </span>
        <?php endif; ?>
    </div>
</div>
