<?php

declare(strict_types=1);

$user = $user ?? null;
$userId = (int)($userId ?? ($user->id ?? 0));
$userThreads = is_array($threads ?? null) ? $threads : (is_array($userThreads ?? null) ? $userThreads : []);
$userPosts = is_array($posts ?? null) ? $posts : (is_array($userPosts ?? null) ? $userPosts : []);
$userFollowers = is_array($followers ?? null) ? $followers : (is_array($userFollowers ?? null) ? $userFollowers : []);
$userFriends = is_array($friends ?? null) ? $friends : (is_array($userFriends ?? null) ? $userFriends : []);
$followerCount = (int)($followerCount ?? count($userFollowers));
$friendCount = (int)($friendCount ?? count($userFriends));
$canViewFriends = !empty($canViewFriends);
$showVisitorsTab = !empty($showVisitorsTab);
$visitorCount = (int)($visitorCount ?? 0);

$activeTab = (string)($activeTab ?? 'threads');
$allowedTabs = ['threads', 'posts', 'followers', 'friends', 'visitors', 'about'];
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'threads';
}
?>
<div class="tabs" data-profile-user-id="<?= $userId ?>">
    <div class="profile-tabs-track" id="profile-tabs-track" data-profile-tabs-track>
        <button type="button" class="profile-tabs-nav-btn profile-tabs-nav-btn--prev" data-profile-tabs-nav="prev" aria-label="<?= sanitize(__('theme.pagination.previous')) ?>" aria-controls="profile-tabs-nav" disabled>
            <i class="fa-solid fa-chevron-left"></i>
        </button>
        <ul class="tabs-nav profile-tabs-nav" id="profile-tabs-nav" role="tablist">
            <li class="tab-item">
                <button type="button" class="tab-link <?= ($activeTab === 'threads') ? 'tab-link--active' : '' ?>" data-target="#tab-threads" data-tab="threads" role="tab" aria-selected="<?= ($activeTab === 'threads') ? 'true' : 'false' ?>">
                    <i class="fa-solid fa-comments text-xs"></i>
                    <span><?= sanitize(__('theme.profile.threads')) ?></span>
                    <span class="tab-count"><?= count($userThreads) ?></span>
                </button>
            </li>
            <li class="tab-item">
                <button type="button" class="tab-link <?= ($activeTab === 'posts') ? 'tab-link--active' : '' ?>" data-target="#tab-posts" data-tab="posts" role="tab" aria-selected="<?= ($activeTab === 'posts') ? 'true' : 'false' ?>">
                    <i class="fa-solid fa-pen-nib text-xs"></i>
                    <span><?= sanitize(__('theme.profile.posts')) ?></span>
                    <span class="tab-count"><?= count($userPosts) ?></span>
                </button>
            </li>
            <li class="tab-item">
                <button type="button" class="tab-link <?= ($activeTab === 'followers') ? 'tab-link--active' : '' ?>" data-target="#tab-followers" data-tab="followers" role="tab" aria-selected="<?= ($activeTab === 'followers') ? 'true' : 'false' ?>">
                    <i class="fa-solid fa-users text-xs"></i>
                    <span><?= sanitize(__('theme.profile.followers')) ?></span>
                    <span class="tab-count"><?= $followerCount ?></span>
                </button>
            </li>
            <li class="tab-item">
                <button type="button" class="tab-link <?= ($activeTab === 'friends') ? 'tab-link--active' : '' ?>" data-target="#tab-friends" data-tab="friends" role="tab" aria-selected="<?= ($activeTab === 'friends') ? 'true' : 'false' ?>">
                    <i class="fa-solid fa-user-group text-xs"></i>
                    <span><?= sanitize(__('theme.profile.friends')) ?></span>
                    <span class="tab-count"><?= $canViewFriends ? $friendCount : '–' ?></span>
                </button>
            </li>
            <?php if ($showVisitorsTab): ?>
                <li class="tab-item">
                    <button type="button" class="tab-link <?= ($activeTab === 'visitors') ? 'tab-link--active' : '' ?>" data-target="#tab-visitors" data-tab="visitors" role="tab" aria-selected="<?= ($activeTab === 'visitors') ? 'true' : 'false' ?>">
                        <i class="fa-solid fa-eye text-xs"></i>
                        <span><?= sanitize(__('theme.profile.visitors')) ?></span>
                        <span class="tab-count"><?= $visitorCount ?></span>
                    </button>
                </li>
            <?php endif; ?>
            <li class="tab-item">
                <button type="button" class="tab-link <?= ($activeTab === 'about') ? 'tab-link--active' : '' ?>" data-target="#tab-about" data-tab="about" role="tab" aria-selected="<?= ($activeTab === 'about') ? 'true' : 'false' ?>">
                    <i class="fa-solid fa-address-card text-xs"></i>
                    <span><?= sanitize(__('theme.profile.about')) ?></span>
                </button>
            </li>
        </ul>
        <button type="button" class="profile-tabs-nav-btn profile-tabs-nav-btn--next" data-profile-tabs-nav="next" aria-label="<?= sanitize(__('theme.pagination.next')) ?>" aria-controls="profile-tabs-nav" disabled>
            <i class="fa-solid fa-chevron-right"></i>
        </button>
    </div>

    <div class="tab-content">
        <div class="tab-pane <?= ($activeTab === 'threads') ? 'active' : '' ?>" id="tab-threads" data-tab="threads" data-loaded="<?= ($activeTab === 'threads') ? '1' : '0' ?>" data-error-text="<?= sanitize(__('theme.profile.tab_error')) ?>" role="tabpanel">
            <?php if ($activeTab === 'threads'): ?>
                <?php load_partial('user/partials/tabs/tab-threads', get_defined_vars()); ?>
            <?php else: ?>
                <?php load_partial('user/partials/tabs/tab-skeleton', get_defined_vars()); ?>
            <?php endif; ?>
        </div>

        <div class="tab-pane <?= ($activeTab === 'posts') ? 'active' : '' ?>" id="tab-posts" data-tab="posts" data-loaded="<?= ($activeTab === 'posts') ? '1' : '0' ?>" data-error-text="<?= sanitize(__('theme.profile.tab_error')) ?>" role="tabpanel">
            <?php if ($activeTab === 'posts'): ?>
                <?php load_partial('user/partials/tabs/tab-posts', get_defined_vars()); ?>
            <?php else: ?>
                <?php load_partial('user/partials/tabs/tab-skeleton', get_defined_vars()); ?>
            <?php endif; ?>
        </div>

        <div class="tab-pane <?= ($activeTab === 'followers') ? 'active' : '' ?>" id="tab-followers" data-tab="followers" data-loaded="<?= ($activeTab === 'followers') ? '1' : '0' ?>" data-error-text="<?= sanitize(__('theme.profile.tab_error')) ?>" role="tabpanel">
            <?php if ($activeTab === 'followers'): ?>
                <?php load_partial('user/partials/tabs/tab-followers', get_defined_vars()); ?>
            <?php else: ?>
                <?php load_partial('user/partials/tabs/tab-skeleton', get_defined_vars()); ?>
            <?php endif; ?>
        </div>

        <div class="tab-pane <?= ($activeTab === 'friends') ? 'active' : '' ?>" id="tab-friends" data-tab="friends" data-loaded="<?= ($activeTab === 'friends') ? '1' : '0' ?>" data-error-text="<?= sanitize(__('theme.profile.tab_error')) ?>" role="tabpanel">
            <?php if ($activeTab === 'friends'): ?>
                <?php load_partial('user/partials/tabs/tab-friends', get_defined_vars()); ?>
            <?php else: ?>
                <?php load_partial('user/partials/tabs/tab-skeleton', get_defined_vars()); ?>
            <?php endif; ?>
        </div>

        <?php if ($showVisitorsTab): ?>
            <div class="tab-pane <?= ($activeTab === 'visitors') ? 'active' : '' ?>" id="tab-visitors" data-tab="visitors" data-loaded="<?= ($activeTab === 'visitors') ? '1' : '0' ?>" data-error-text="<?= sanitize(__('theme.profile.tab_error')) ?>" role="tabpanel">
                <?php if ($activeTab === 'visitors'): ?>
                    <?php load_partial('user/partials/tabs/tab-visitors', get_defined_vars()); ?>
                <?php else: ?>
                    <?php load_partial('user/partials/tabs/tab-skeleton', get_defined_vars()); ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="tab-pane <?= ($activeTab === 'about') ? 'active' : '' ?>" id="tab-about" data-tab="about" data-loaded="<?= ($activeTab === 'about') ? '1' : '0' ?>" data-error-text="<?= sanitize(__('theme.profile.tab_error')) ?>" role="tabpanel">
            <?php if ($activeTab === 'about'): ?>
                <?php load_partial('user/partials/tabs/tab-about', get_defined_vars()); ?>
            <?php else: ?>
                <?php load_partial('user/partials/tabs/tab-skeleton', get_defined_vars()); ?>
            <?php endif; ?>
        </div>
    </div>
</div>
