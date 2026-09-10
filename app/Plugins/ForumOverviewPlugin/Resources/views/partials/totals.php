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
            <span><?= htmlspecialchars(__('plugins.forum_overview.totals.topics')) ?></span>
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
            <span><?= htmlspecialchars(__('plugins.forum_overview.totals.posts')) ?></span>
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
            <span><?= htmlspecialchars(__('plugins.forum_overview.totals.members')) ?></span>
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
            <span><?= htmlspecialchars(__('plugins.forum_overview.totals.online')) ?></span>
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
            <span><?= htmlspecialchars(__('plugins.forum_overview.totals.latest_member')) ?></span>
            <span class="overview-total__icon">
                <i class="fa-solid fa-user-plus"></i>
            </span>
        </div>
        <div>
            <?php if ($latestMember !== null && !empty($latestMember['username'])): ?>
                <?php
                $latestId = (int)($latestMember['id'] ?? 0);
                $latestName = (string)$latestMember['username'];
                $latestUrl = function_exists('site_url') ? site_url('/user/' . $latestId) : '/user/' . $latestId;
                ?>
                <div class="overview-total__latest">
                    <?php if ($showAvatar): ?>
                        <div class="overview-avatar-wrap">
                            <?= $avatarProvider->getAvatar($latestId, $latestName, 'xs') ?>
                        </div>
                    <?php endif; ?>
                    <a href="<?= htmlspecialchars($latestUrl) ?>">
                        <?= htmlspecialchars($latestName) ?>
                    </a>
                </div>
            <?php else: ?>
                <span class="overview-item__meta">
                    <?= htmlspecialchars(__('plugins.forum_overview.totals.no_member_yet')) ?>
                </span>
            <?php endif; ?>
        </div>
    </div>
</div>
