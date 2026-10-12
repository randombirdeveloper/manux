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
<div class="overview-totals-grid">
    <div class="overview-total">
        <div class="overview-total__header">
            <span><?= htmlspecialchars((string)__('plugins.forum_overview.totals.topics', [], $locale ?? null)) ?></span>
            <span class="overview-total__icon">
                <i class="fa-solid fa-comments"></i>
            </span>
        </div>
        <div class="overview-total__value">
            <?= number_format($totalTopics) ?>
        </div>
    </div>

    <div class="overview-total">
        <div class="overview-total__header">
            <span><?= htmlspecialchars((string)__('plugins.forum_overview.totals.posts', [], $locale ?? null)) ?></span>
            <span class="overview-total__icon">
                <i class="fa-solid fa-message"></i>
            </span>
        </div>
        <div class="overview-total__value">
            <?= number_format($totalPosts) ?>
        </div>
    </div>

    <div class="overview-total">
        <div class="overview-total__header">
            <span><?= htmlspecialchars((string)__('plugins.forum_overview.totals.members', [], $locale ?? null)) ?></span>
            <span class="overview-total__icon">
                <i class="fa-solid fa-users"></i>
            </span>
        </div>
        <div class="overview-total__value">
            <?= number_format($totalMembers) ?>
        </div>
    </div>

    <div class="overview-total">
        <div class="overview-total__header">
            <span><?= htmlspecialchars((string)__('plugins.forum_overview.totals.online', [], $locale ?? null)) ?></span>
            <span class="overview-total__icon">
                <i class="fa-solid fa-signal"></i>
            </span>
        </div>
        <div class="overview-total__value">
            <?= number_format($onlineCount) ?>
        </div>
    </div>

    <div class="overview-total">
        <div class="overview-total__header">
            <span><?= htmlspecialchars((string)__('plugins.forum_overview.totals.latest_member', [], $locale ?? null)) ?></span>
            <span class="overview-total__icon">
                <i class="fa-solid fa-user-plus"></i>
            </span>
        </div>
        <div>
            <?php if ($latestMember !== null && !empty($latestMember['username'])): ?>
                <?php
                $latestId = (int)($latestMember['id'] ?? 0);
                $latestName = trim((string)$latestMember['username']);
                $displayLatestName = $latestName !== '' ? $latestName : (string)__('admin.common.unknown_author', [], $locale ?? null);
                $latestUsernameParam = $latestName !== '' ? $latestName : 'user';
                $latestUrl = function_exists('route')
                    ? route('user.profile', ['username' => $latestUsernameParam, 'id' => (string)$latestId], $locale ?? null)
                    : '/user/' . $latestId;
                ?>
                <div class="overview-total__latest">
                    <?php if ($showAvatar): ?>
                        <div class="overview-avatar-wrap">
                            <a href="<?= htmlspecialchars($latestUrl) ?>" class="overview-avatar-link" title="<?= htmlspecialchars($displayLatestName) ?>">
                                <?= $avatarProvider->getAvatar($latestId, $displayLatestName, 'xs') ?>
                            </a>
                        </div>
                    <?php endif; ?>
                    <a href="<?= htmlspecialchars($latestUrl) ?>">
                        <?= htmlspecialchars($displayLatestName) ?>
                    </a>
                </div>
            <?php else: ?>
                <span class="overview-item__meta">
                    <?= htmlspecialchars((string)__('plugins.forum_overview.totals.no_member_yet', [], $locale ?? null)) ?>
                </span>
            <?php endif; ?>
        </div>
    </div>
</div>
