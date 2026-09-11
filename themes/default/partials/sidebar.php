<?php

declare(strict_types=1);

$currentUserId = current_user_id() ?? 0;
$currentUsername = (string)($_SESSION['username'] ?? ($_SESSION['user']['username'] ?? ''));
$currentUserAvatar = (string)($_SESSION['avatar'] ?? ($_SESSION['user']['avatar'] ?? ''));
$currentUserRole = (string)($_SESSION['role_name'] ?? ($_SESSION['user']['role_name'] ?? __('components.navbar.members')));
$currentUserPoints = (int)($_SESSION['reputation'] ?? 0);
$userInitials = mb_strtoupper(mb_substr($currentUsername !== '' ? $currentUsername : 'M', 0, 2, 'UTF-8'), 'UTF-8');

$forumStats = $forumStats ?? ($stats ?? []);

$statThreads = (int)($forumStats['threads'] ?? 0);
$statPosts = (int)($forumStats['posts'] ?? 0);
$statMembers = (int)($forumStats['members'] ?? 0);
$latestMemberName = (string)($forumStats['latest_member'] ?? '');
$onlineMembersList = (array)($forumStats['online_members'] ?? []);
$sidebarThreads = (array)($forumStats['latest_threads'] ?? []);
?>
<aside class="forum-sidebar">
    <div class="sidebar-widget" data-widget-id="quick-profile">
        <div class="sidebar-widget__header">
            <h3 class="sidebar-widget__title">
                <i class="fa-solid <?= $currentUserId > 0 ? 'fa-user-check' : 'fa-door-open' ?>"></i>
                <?= htmlspecialchars($currentUserId > 0 ? __('theme.sidebar.member_panel') : __('theme.sidebar.welcome_guest')) ?>
            </h3>
            <button type="button" class="sidebar-widget__toggle" aria-label="<?= htmlspecialchars((string)__('theme.sidebar.collapse_widget')) ?>">
                <i class="fa-solid fa-chevron-down"></i>
            </button>
        </div>
        <div class="sidebar-widget__body">
            <?php if ($currentUserId > 0): ?>
                <div class="user-quick-profile">
                    <div class="user-quick-profile__avatar-wrap">
                        <?php if ($currentUserAvatar !== ''): ?>
                            <img src="<?= htmlspecialchars($currentUserAvatar) ?>" alt="<?= htmlspecialchars($currentUsername) ?>" class="user-quick-profile__avatar" />
                        <?php else: ?>
                            <div class="avatar-fallback avatar-fallback--lg"><?= htmlspecialchars($userInitials) ?></div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h4 class="user-quick-profile__name"><?= htmlspecialchars($currentUsername) ?></h4>
                        <span class="badge badge--primary user-quick-profile__role"><?= htmlspecialchars($currentUserRole) ?></span>
                    </div>

                    <div class="user-quick-profile__stats">
                        <div class="user-quick-profile__stat-item">
                            <span class="user-quick-profile__stat-value"><?= $currentUserPoints ?></span>
                            <span class="user-quick-profile__stat-label"><?= htmlspecialchars(__('gamification.leaderboard.points')) ?></span>
                        </div>
                        <div class="user-quick-profile__stat-item">
                            <span class="user-quick-profile__stat-value"><?= $statThreads ?></span>
                            <span class="user-quick-profile__stat-label"><?= htmlspecialchars(__('theme.sidebar.member_topics')) ?></span>
                        </div>
                        <div class="user-quick-profile__stat-item">
                            <span class="user-quick-profile__stat-value"><?= $statPosts ?></span>
                            <span class="user-quick-profile__stat-label"><?= htmlspecialchars(__('theme.sidebar.member_posts')) ?></span>
                        </div>
                    </div>

                    <div class="btn--block mt-2">
                        <a href="<?= htmlspecialchars(function_exists('route') ? route('threads.create') : url('/threads/create')) ?>" class="btn btn--primary btn--sm btn--block">
                            <i class="fa-solid fa-plus mr-1"></i><?= htmlspecialchars(__('threads.create_title')) ?>
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="guest-welcome-card">
                    <div class="guest-welcome-card__icon">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <p class="guest-welcome-card__text">
                        <?= htmlspecialchars(__('theme.sidebar.guest_desc')) ?>
                    </p>
                    <div class="guest-welcome-card__actions">
                        <a href="<?= htmlspecialchars(function_exists('route') ? route('login') : url('/login')) ?>" class="btn btn--outline btn--sm btn--block">
                            <i class="fa-solid fa-right-to-bracket mr-1"></i><?= htmlspecialchars(__('components.navbar.login')) ?>
                        </a>
                        <a href="<?= htmlspecialchars(function_exists('route') ? route('register') : url('/register')) ?>" class="btn btn--primary btn--sm btn--block">
                            <i class="fa-solid fa-user-plus mr-1"></i><?= htmlspecialchars(__('components.navbar.register')) ?>
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($showSidebarStats)): ?>
        <div class="sidebar-widget" data-widget-id="stats">
            <div class="sidebar-widget__header">
                <h3 class="sidebar-widget__title">
                    <i class="fa-solid fa-chart-simple"></i>
                    <?= htmlspecialchars(__('theme.sidebar.statistics')) ?>
                </h3>
                <button type="button" class="sidebar-widget__toggle" aria-label="<?= htmlspecialchars((string)__('theme.sidebar.collapse_widget')) ?>">
                    <i class="fa-solid fa-chevron-down"></i>
                </button>
            </div>
            <div class="sidebar-widget__body">
                <div class="forum-stats-grid">
                    <div class="forum-stat-box">
                        <span class="forum-stat-box__value"><?= number_format($statThreads) ?></span>
                        <span class="forum-stat-box__label"><?= htmlspecialchars(__('messages.threads')) ?></span>
                    </div>
                    <div class="forum-stat-box">
                        <span class="forum-stat-box__value"><?= number_format($statPosts) ?></span>
                        <span class="forum-stat-box__label"><?= htmlspecialchars(__('theme.postbit.posts')) ?></span>
                    </div>
                    <div class="forum-stat-box">
                        <span class="forum-stat-box__value"><?= number_format($statMembers) ?></span>
                        <span class="forum-stat-box__label"><?= htmlspecialchars(__('components.navbar.members')) ?></span>
                    </div>
                    <div class="forum-stat-box">
                        <span class="forum-stat-box__value truncate" title="<?= htmlspecialchars($latestMemberName) ?>">
                            <?= htmlspecialchars($latestMemberName !== '' ? $latestMemberName : '-') ?>
                        </span>
                        <span class="forum-stat-box__label"><?= htmlspecialchars(__('theme.sidebar.latest_member')) ?></span>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($sidebarThreads)): ?>
        <div class="sidebar-widget" data-widget-id="latest-activity">
            <div class="sidebar-widget__header">
                <h3 class="sidebar-widget__title">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    <?= htmlspecialchars(__('theme.sidebar.latest_activity')) ?>
                </h3>
                <button type="button" class="sidebar-widget__toggle" aria-label="<?= htmlspecialchars((string)__('theme.sidebar.collapse_widget')) ?>">
                    <i class="fa-solid fa-chevron-down"></i>
                </button>
            </div>
            <div class="sidebar-widget__body">
                <div class="latest-threads-list">
                    <?php foreach ($sidebarThreads as $st): ?>
                        <?php
                        $stAuthor = (string)($st->author_name ?? ($st->username ?? __('components.forum.author')));
                        $stAvatar = (string)($st->author_avatar ?? ($st->avatar ?? ''));
                        $stInitials = mb_strtoupper(mb_substr($stAuthor !== '' ? $stAuthor : 'M', 0, 2, 'UTF-8'), 'UTF-8');
                        $stUrl = function_exists('route') ? route('threads.show', ['id' => $st->id]) : url('/threads/' . $st->id);
                        ?>
                        <div class="latest-thread-item">
                            <?php if ($stAvatar !== ''): ?>
                                <img src="<?= htmlspecialchars($stAvatar) ?>" alt="<?= htmlspecialchars($stAuthor) ?>" class="latest-thread-item__avatar" />
                            <?php else: ?>
                                <div class="avatar-fallback avatar-fallback--sm"><?= htmlspecialchars($stInitials) ?></div>
                            <?php endif; ?>
                            <div class="latest-thread-item__content">
                                <a href="<?= htmlspecialchars($stUrl) ?>" class="latest-thread-item__title" title="<?= htmlspecialchars($st->title) ?>">
                                    <?= htmlspecialchars($st->title) ?>
                                </a>
                                <div class="latest-thread-item__meta">
                                    <span><?= htmlspecialchars($stAuthor) ?></span>
                                    <span>&bull;</span>
                                    <span><?= htmlspecialchars(substr((string)$st->created_at, 0, 10)) ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="sidebar-widget" data-widget-id="online-members">
        <div class="sidebar-widget__header">
            <h3 class="sidebar-widget__title">
                <i class="fa-solid fa-circle-dot text-success"></i>
                <?= htmlspecialchars(__('theme.sidebar.online_members')) ?>
            </h3>
            <button type="button" class="sidebar-widget__toggle" aria-label="<?= htmlspecialchars((string)__('theme.sidebar.collapse_widget')) ?>">
                <i class="fa-solid fa-chevron-down"></i>
            </button>
        </div>
        <div class="sidebar-widget__body">
            <?php if (!empty($onlineMembersList)): ?>
                <div class="online-members-list">
                    <?php foreach ($onlineMembersList as $mem): ?>
                        <?php
                        $mName = (string)($mem['username'] ?? '');
                        $mAvatar = (string)($mem['avatar'] ?? '');
                        $mInitials = mb_strtoupper(mb_substr($mName !== '' ? $mName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
                        $mUrl = function_exists('route') ? route('user.profile', ['username' => $mName, 'id' => $mName]) : url('/u/' . rawurlencode($mName));
                        ?>
                        <a href="<?= htmlspecialchars($mUrl) ?>" class="inline-block" title="<?= htmlspecialchars($mName) ?>">
                            <?php if ($mAvatar !== ''): ?>
                                <img src="<?= htmlspecialchars($mAvatar) ?>" alt="<?= htmlspecialchars($mName) ?>" class="online-member-avatar" />
                            <?php else: ?>
                                <div class="avatar-fallback avatar-fallback--sm"><?= htmlspecialchars($mInitials) ?></div>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
                <div class="online-members-count">
                    <span><?= htmlspecialchars(__('components.navbar.members')) ?>: <strong><?= count($onlineMembersList) ?></strong></span>
                </div>
            <?php else: ?>
                <div class="online-members-empty">
                    <?= htmlspecialchars(__('theme.stats.no_online_users')) ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</aside>
