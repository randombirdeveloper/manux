<?php

declare(strict_types=1);

load_partial('head', get_defined_vars());

if (isset($shellModel) && $shellModel instanceof \App\View\ViewModels\ShellViewModel && !$shellModel->isShellNodeVisible('shell-header', 'shell-header-compact', 'header')) {
    return;
}

$currentUserId = current_user_id() ?? 0;
$currentUsername = (string)($_SESSION['username'] ?? ($_SESSION['user']['username'] ?? ''));
$currentUserAvatar = !empty($currentUserAvatar)
    ? (string)$currentUserAvatar
    : (function_exists('current_user_avatar') ? current_user_avatar($currentUserId) : \App\Http\Helpers\WebAuthHelper::getUserAvatar($currentUserId));
$userInitials = mb_strtoupper(mb_substr($currentUsername !== '' ? $currentUsername : 'M', 0, 2, 'UTF-8'), 'UTF-8');
$currentLocale = (string)($_GET['lang'] ?? ($_SESSION['locale'] ?? 'tr'));
$currentUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
$siteTitle = (string)($siteTitle ?? (defined('APP_NAME') ? APP_NAME : 'Manux'));
$siteName = (string)($siteName ?? $siteTitle);
$unreadNotificationsCount = (int)($unreadNotificationsCount ?? (function_exists('unread_notifications_count') ? unread_notifications_count($currentUserId) : 0));
$isAdmin = current_user_has_capability(\App\Domain\Enums\SystemCapability::ADMIN_ACCESS, $currentUserId)
    || current_user_has_capability(\App\Domain\Enums\SystemCapability::ROOT, $currentUserId);

$headerConfig = header_config();
$utilityConfig = $headerConfig->getUtilityConfig();
$skipText = (string)__('theme.skip_to_content');

$rawSidebarState = (string)($_COOKIE['sidebar_state'] ?? ($initialSidebarState ?? 'full'));
$currentSidebarState = in_array($rawSidebarState, ['full', 'icons', 'closed'], true) ? $rawSidebarState : 'full';
$toggleAriaExpanded = $currentSidebarState !== 'closed' ? 'true' : 'false';
$toggleAriaLabel = $currentSidebarState === 'full'
    ? (string)__('theme.sidebar_nav.collapse_to_icons', [], $currentLocale)
    : ($currentSidebarState === 'icons'
        ? (string)__('theme.sidebar_nav.hide_menu', [], $currentLocale)
        : (string)__('theme.sidebar_nav.show_menu', [], $currentLocale));
$showHeaderSearch = !isset($shellModel) || !$shellModel instanceof \App\View\ViewModels\ShellViewModel || $shellModel->isShellNodeVisible('hdr-compact-search', 'hdr-search', 'quick-search', 'header-search');
$showHeaderUtilities = !isset($shellModel) || !$shellModel instanceof \App\View\ViewModels\ShellViewModel || $shellModel->isShellNodeVisible('hdr-compact-user', 'hdr-user', 'header-user-menu', 'header-account-menu');
?>
<a href="#main-content" class="skip-to-content sr-only">
    <?= sanitize($skipText) ?>
</a>
<header class="header-compact site-header site-header--compact site-header--sticky" id="site-header" data-shell-section="shell-header">
    <div class="header-compact__inner site-header__inner">
        <div class="header-compact__left">
            <button type="button" id="sidebar-toggle" class="header-compact__toggle btn btn--ghost btn--icon"
                    aria-label="<?= sanitize($toggleAriaLabel) ?>"
                    aria-controls="sidebar-nav"
                    aria-expanded="<?= $toggleAriaExpanded ?>"
                    data-label-full="<?= sanitize((string)__('theme.sidebar_nav.collapse_to_icons', [], $currentLocale)) ?>"
                    data-label-icons="<?= sanitize((string)__('theme.sidebar_nav.hide_menu', [], $currentLocale)) ?>"
                    data-label-closed="<?= sanitize((string)__('theme.sidebar_nav.show_menu', [], $currentLocale)) ?>">
                <i class="fa-solid fa-bars"></i>
            </button>
            <?php load_partial('header-brand', get_defined_vars()); ?>
        </div>

        <div class="header-compact__search site-header__search<?= $showHeaderSearch ? '' : ' hidden' ?>" role="search">
            <i class="fa-solid fa-magnifying-glass site-header__search-icon" aria-hidden="true"></i>
            <input type="search" name="q" id="global-search-input" class="site-header__search-input" placeholder="<?= sanitize((string)__('theme.header.search_placeholder')) ?>" autocomplete="off" data-action="open-spotlight" />
            <button type="button" class="site-header__search-kbd cursor-pointer" data-action="open-spotlight" aria-label="<?= sanitize((string)__('command_palette.placeholder')) ?>" title="<?= sanitize((string)__('command_palette.placeholder')) ?>"><?= '⌘K' ?></button>
        </div>

        <div class="header-compact__utilities site-header__utilities<?= $showHeaderUtilities ? '' : ' hidden' ?>">
            <?php if ($currentUserId > 0): ?>
                <?php if (!empty($utilityConfig['notifications'])): ?>
                    <button type="button" class="btn btn--ghost btn--icon relative" data-action="open-notifications-drawer" title="<?= sanitize(__('notifications.center.title')) ?>" aria-label="<?= sanitize((string)__('theme.header.notifications')) ?>">
                        <i class="fa-regular fa-bell text-sm"></i>
                        <?php if ($unreadNotificationsCount > 0): ?>
                            <span class="notification-indicator"></span>
                        <?php endif; ?>
                    </button>
                <?php endif; ?>

                <a href="<?= sanitize(route('messages.index')) ?>" class="btn btn--ghost btn--icon relative" title="<?= sanitize(__('theme.header.messages')) ?>" aria-label="<?= sanitize((string)__('theme.header.messages')) ?>">
                    <i class="fa-regular fa-envelope text-sm"></i>
                </a>

                <?php if (!empty($utilityConfig['account_menu'])): ?>
                    <div class="dropdown" id="header-user-dropdown">
                        <button type="button" class="user-chip-btn dropdown-toggle" aria-expanded="false" aria-haspopup="true" id="user-menu-button">
                            <?php if ($currentUserAvatar !== ''): ?>
                                <img src="<?= sanitize($currentUserAvatar) ?>" alt="<?= sanitize($currentUsername) ?>" class="user-chip-btn__avatar" width="32" height="32" decoding="async" />
                            <?php else: ?>
                                <div class="user-chip-btn__avatar-fallback">
                                    <?= sanitize($userInitials) ?>
                                </div>
                            <?php endif; ?>
                            <span class="user-chip-btn__name">
                                <?= sanitize($currentUsername) ?>
                            </span>
                            <i class="fa-solid fa-chevron-down text-[9px] text-dim ml-0.5"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu--right w-52" aria-labelledby="user-menu-button">
                            <div class="dropdown-header">
                                <span class="font-bold text-white block truncate"><?= sanitize($currentUsername) ?></span>
                            </div>
                            <a href="<?= sanitize(route('user.profile', ['username' => $currentUsername, 'id' => (string)$currentUserId])) ?>" class="dropdown-item">
                                <i class="fa-solid fa-user text-xs"></i>
                                <span><?= sanitize((string)__('theme.header.profile')) ?></span>
                            </a>
                            <a href="<?= sanitize(route('user.settings.index')) ?>" class="dropdown-item">
                                <i class="fa-solid fa-gear text-xs"></i>
                                <span><?= sanitize((string)__('theme.header.settings')) ?></span>
                            </a>
                            <a href="<?= sanitize(route('messages.index')) ?>" class="dropdown-item">
                                <i class="fa-regular fa-envelope text-xs"></i>
                                <span><?= sanitize((string)__('theme.header.messages')) ?></span>
                            </a>
                            <a href="<?= sanitize(route('notifications.index')) ?>" class="dropdown-item">
                                <i class="fa-regular fa-bell text-xs"></i>
                                <span><?= sanitize((string)__('notifications.center.title')) ?></span>
                                <?php if ($unreadNotificationsCount > 0): ?>
                                    <span class="badge badge--primary ml-auto"><?= $unreadNotificationsCount ?></span>
                                <?php endif; ?>
                            </a>
                            <a href="<?= sanitize(route('bookmarks.index')) ?>" class="dropdown-item">
                                <i class="fa-regular fa-bookmark text-xs"></i>
                                <span><?= sanitize((string)__('theme.header.bookmarks')) ?></span>
                            </a>
                            <a href="<?= sanitize(route('subscriptions.index')) ?>" class="dropdown-item">
                                <i class="fa-solid fa-bell text-xs"></i>
                                <span><?= sanitize((string)__('theme.header.subscriptions')) ?></span>
                            </a>
                            <?= \App\View\SlotRegistry::render('header.user_dropdown_items', [
                                'is_admin' => $isAdmin,
                                'locale' => $currentLocale,
                                'mobile' => false,
                            ]) ?>
                            <?php if ($isAdmin): ?>
                                <div class="dropdown-divider"></div>
                                <a href="<?= sanitize(function_exists('route') ? route('admin.path') : admin_url()) ?>" hx-boost="false" data-full-navigation="true" data-no-boost="true" class="dropdown-item">
                                    <i class="fa-solid fa-shield-halved text-xs text-primary"></i>
                                    <span><?= sanitize((string)__('theme.header.admin_cp')) ?></span>
                                </a>
                            <?php endif; ?>
                            <div class="dropdown-divider"></div>
                            <form action="<?= sanitize(route('logout')) ?>" method="post" class="p-0 m-0" hx-boost="false">
                                <input type="hidden" name="_token" value="<?= sanitize(function_exists('csrf_token') ? csrf_token() : '') ?>" />
                                <input type="hidden" name="csrf_token" value="<?= sanitize(function_exists('csrf_token') ? csrf_token() : '') ?>" />
                                <button type="submit" class="dropdown-item dropdown-item--danger">
                                    <i class="fa-solid fa-right-from-bracket text-xs"></i>
                                    <span><?= sanitize((string)__('theme.header.logout')) ?></span>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="site-header__auth-buttons">
                    <a href="<?= sanitize(route('login')) ?>" class="btn btn--ghost btn--sm" hx-boost="false">
                        <i class="fa-solid fa-right-to-bracket mr-1 text-[11px]"></i><?= sanitize(__('components.navbar.login')) ?>
                    </a>
                    <a href="<?= sanitize(route('register')) ?>" class="btn btn--primary btn--sm" hx-boost="false">
                        <i class="fa-solid fa-user-plus text-[11px] mr-1"></i><?= sanitize(__('components.navbar.register')) ?>
                    </a>
                </div>
            <?php endif; ?>

            <button type="button" id="mobile-search-toggle" class="site-header__mobile-search-toggle site-header__mobile-toggle" aria-label="<?= sanitize((string)__('theme.header.search_placeholder')) ?>" aria-expanded="false" aria-controls="mobile-search-bar">
                <i class="fa-solid fa-magnifying-glass text-sm"></i>
            </button>
        </div>
    </div>

    <div id="mobile-search-bar" class="site-header__mobile-search-bar hidden" role="region" aria-label="<?= sanitize((string)__('theme.header.search_placeholder')) ?>">
        <form action="<?= sanitize(route('search.results')) ?>" method="get" class="site-header__mobile-search-form" role="search">
            <i class="fa-solid fa-magnifying-glass site-header__mobile-search-icon" aria-hidden="true"></i>
            <input type="search" name="q" id="mobile-search-input" class="site-header__mobile-search-input" placeholder="<?= sanitize((string)__('theme.header.search_placeholder')) ?>" autocomplete="off" />
            <button type="button" id="mobile-search-close" class="site-header__mobile-search-close" aria-label="<?= sanitize((string)__('search_engine.clear_search')) ?>">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </form>
    </div>
</header>
