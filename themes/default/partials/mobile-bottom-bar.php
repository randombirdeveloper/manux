<?php

declare(strict_types=1);

$currentUserId = (int)($currentUserId ?? (function_exists('current_user_id') ? (current_user_id() ?? 0) : ($_SESSION['user_id'] ?? 0)));
$currentUsername = (string)($currentUsername ?? ($_SESSION['username'] ?? ($_SESSION['user']['username'] ?? 'user')));
$unreadCount = (int)($unreadNotificationsCount ?? (function_exists('unread_notifications_count') ? unread_notifications_count($currentUserId) : 0));

$pageNavigation = $navigation ?? (class_exists(\App\View\TemplateEngine::class) ? \App\View\TemplateEngine::getShared('navigation', []) : []);
if (!is_array($pageNavigation)) {
    $pageNavigation = [];
}

$isHome = !empty($pageNavigation['home']);
$isSearch = !empty($pageNavigation['search']);
$isCreate = !empty($pageNavigation['create']);
$isNotifications = !empty($pageNavigation['notifications']);
$isProfile = !empty($pageNavigation['profile']);
$isThread = !empty($pageNavigation['thread']);
?>
<nav class="mobile-bottom-bar" data-mobile-bottom-bar aria-label="<?= sanitize((string)__('components.bottom_bar.name')) ?>">
    <a href="<?= sanitize(route('forum.index')) ?>"
       class="mobile-bottom-bar-item <?= $isHome ? 'active' : '' ?>"
       data-nav-target="home"
       <?= $isHome ? 'aria-current="page"' : '' ?>
       aria-label="<?= sanitize((string)__('components.bottom_bar.home')) ?>">
        <i class="fa-solid fa-house" aria-hidden="true"></i>
        <span><?= sanitize((string)__('components.bottom_bar.home')) ?></span>
    </a>

    <a href="<?= sanitize(route('search.results')) ?>"
       class="mobile-bottom-bar-item <?= $isSearch ? 'active' : '' ?>"
       data-nav-target="search"
       <?= $isSearch ? 'aria-current="page"' : '' ?>
       aria-label="<?= sanitize((string)__('components.bottom_bar.search')) ?>">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <span><?= sanitize((string)__('components.bottom_bar.search')) ?></span>
    </a>

    <?php if ($isThread): ?>
        <a href="#reply-form"
           class="mobile-bottom-bar-fab"
           data-nav-target="reply"
           data-action="scroll-to-reply"
           data-label-create="<?= sanitize((string)__('components.bottom_bar.new_topic')) ?>"
           data-label-reply="<?= sanitize((string)__('components.bottom_bar.reply')) ?>"
           data-url-create="<?= sanitize(route('threads.create')) ?>"
           aria-label="<?= sanitize((string)__('components.bottom_bar.reply')) ?>">
            <i class="fa-solid fa-reply" aria-hidden="true"></i>
        </a>
    <?php else: ?>
        <a href="<?= sanitize(route('threads.create')) ?>"
           class="mobile-bottom-bar-fab <?= $isCreate ? 'active' : '' ?>"
           data-nav-target="create"
           data-label-create="<?= sanitize((string)__('components.bottom_bar.new_topic')) ?>"
           data-label-reply="<?= sanitize((string)__('components.bottom_bar.reply')) ?>"
           data-url-create="<?= sanitize(route('threads.create')) ?>"
           <?= $isCreate ? 'aria-current="page"' : '' ?>
           aria-label="<?= sanitize((string)__('components.bottom_bar.new_topic')) ?>">
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
        </a>
    <?php endif; ?>

    <?php if ($currentUserId > 0): ?>
        <a href="<?= sanitize(route('notifications.index')) ?>"
           class="mobile-bottom-bar-item <?= $isNotifications ? 'active' : '' ?>"
           data-nav-target="notifications"
           data-action="open-notifications-drawer"
           <?= $isNotifications ? 'aria-current="page"' : '' ?>
           aria-label="<?= sanitize((string)__('components.bottom_bar.notifications')) ?>">
            <i class="fa-solid fa-bell" aria-hidden="true"></i>
            <span><?= sanitize((string)__('components.bottom_bar.notifications')) ?></span>
            <?php if ($unreadCount > 0): ?>
                <span class="mobile-bottom-bar-badge"><?= $unreadCount > 99 ? '99+' : (string)$unreadCount ?></span>
            <?php endif; ?>
        </a>
    <?php else: ?>
        <a href="<?= sanitize(route('login') . '?return_to=' . urlencode(route('notifications.index'))) ?>"
           class="mobile-bottom-bar-item <?= $isNotifications ? 'active' : '' ?>"
           data-nav-target="notifications"
           <?= $isNotifications ? 'aria-current="page"' : '' ?>
           aria-label="<?= sanitize((string)__('components.bottom_bar.notifications')) ?>">
            <i class="fa-solid fa-bell" aria-hidden="true"></i>
            <span><?= sanitize((string)__('components.bottom_bar.notifications')) ?></span>
            <?php if ($unreadCount > 0): ?>
                <span class="mobile-bottom-bar-badge"><?= $unreadCount > 99 ? '99+' : (string)$unreadCount ?></span>
            <?php endif; ?>
        </a>
    <?php endif; ?>

    <?php if ($currentUserId > 0): ?>
        <a href="<?= sanitize(route('user.profile', ['username' => $currentUsername, 'id' => (string)$currentUserId])) ?>"
           class="mobile-bottom-bar-item <?= $isProfile ? 'active' : '' ?>"
           data-nav-target="profile"
           <?= $isProfile ? 'aria-current="page"' : '' ?>
           aria-label="<?= sanitize((string)__('components.bottom_bar.profile')) ?>">
            <i class="fa-solid fa-user" aria-hidden="true"></i>
            <span><?= sanitize((string)__('components.bottom_bar.profile')) ?></span>
        </a>
    <?php else: ?>
        <a href="<?= sanitize(route('login')) ?>"
           class="mobile-bottom-bar-item <?= $isProfile ? 'active' : '' ?>"
           data-nav-target="profile"
           hx-boost="false"
           <?= $isProfile ? 'aria-current="page"' : '' ?>
           aria-label="<?= sanitize((string)__('components.bottom_bar.login')) ?>">
            <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
            <span><?= sanitize((string)__('components.bottom_bar.login')) ?></span>
        </a>
    <?php endif; ?>
</nav>
