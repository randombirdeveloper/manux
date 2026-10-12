<?php

declare(strict_types=1);

$headerConfig = header_config();
$logoConfig = $headerConfig->getLogoConfig();
$primaryNav = $headerConfig->getPrimaryNav();
$utilityConfig = $headerConfig->getUtilityConfig();

$logoText = !empty($logoConfig['text_key']) ? __((string)$logoConfig['text_key']) : ($siteTitle ?? 'Manux');
$logoSubtitle = !empty($logoConfig['subtitle_key']) ? __((string)$logoConfig['subtitle_key']) : '';
$logoIcon = (string)($logoConfig['icon'] ?? 'fa-fire-flame-curved');
$logoSrc = (string)($logoConfig['src'] ?? '');
$currentUri = (string)($currentUri ?? ($_SERVER['REQUEST_URI'] ?? '/'));
$currentLocale = (string)($currentLocale ?? ($_GET['lang'] ?? ($_SESSION['locale'] ?? 'tr')));
$currentUserId = (int)($currentUserId ?? (current_user_id() ?? 0));
$currentUsername = (string)($_SESSION['username'] ?? ($_SESSION['user']['username'] ?? ''));
$currentUserAvatar = !empty($currentUserAvatar)
    ? (string)$currentUserAvatar
    : (function_exists('current_user_avatar') ? current_user_avatar($currentUserId) : \App\Http\Helpers\WebAuthHelper::getUserAvatar($currentUserId));
$userInitials = mb_strtoupper(mb_substr($currentUsername !== '' ? $currentUsername : 'M', 0, 2, 'UTF-8'), 'UTF-8');
$unreadNotificationsCount = (int)($unreadNotificationsCount ?? (function_exists('unread_notifications_count') ? unread_notifications_count($currentUserId) : 0));
$isAdmin = current_user_has_capability(\App\Domain\Enums\SystemCapability::ADMIN_ACCESS, $currentUserId)
    || current_user_has_capability(\App\Domain\Enums\SystemCapability::ROOT, $currentUserId);
$showHeaderSearch = !isset($shellModel) || !$shellModel instanceof \App\View\ViewModels\ShellViewModel || $shellModel->isShellNodeVisible('hdr-search', 'quick-search', 'header-search');
$showHeaderNav = !isset($shellModel) || !$shellModel instanceof \App\View\ViewModels\ShellViewModel || $shellModel->isShellNodeVisible('hdr-nav', 'header-nav');
$showHeaderUtilities = !isset($shellModel) || !$shellModel instanceof \App\View\ViewModels\ShellViewModel || $shellModel->isShellNodeVisible('hdr-user', 'hdr-user-menu', 'header-user-menu', 'header-account-menu');
?>
<div class="site-header__inner">
    <?php load_partial('header-brand', get_defined_vars()); ?>

    <div class="site-header__search<?= $showHeaderSearch ? '' : ' hidden' ?>" role="search">
        <i class="fa-solid fa-magnifying-glass site-header__search-icon" aria-hidden="true"></i>
        <input type="search" name="q" id="global-search-input" class="site-header__search-input" placeholder="<?= sanitize((string)__('theme.header.search_placeholder')) ?>" autocomplete="off" data-action="open-spotlight" />
        <button type="button" class="site-header__search-kbd cursor-pointer" data-action="open-spotlight" aria-label="<?= sanitize((string)__('command_palette.placeholder')) ?>" title="<?= sanitize((string)__('command_palette.placeholder')) ?>"><?= '⌘K' ?></button>
    </div>

    <nav class="navbar site-header__nav<?= $showHeaderNav ? '' : ' hidden' ?>" role="navigation" aria-label="<?= sanitize((string)__('components.navbar.name')) ?>">
        <?php foreach ($primaryNav as $navItem): ?>
            <?php
            $navRoute = (string)($navItem['route'] ?? '');
            $navUrl = (string)($navItem['url'] ?? '/');
            $navLabel = !empty($navItem['label_key']) ? __((string)$navItem['label_key']) : (string)($navItem['label'] ?? '');
            $navIcon = (string)($navItem['icon'] ?? '');
            $navPath = (string)parse_url($navUrl, PHP_URL_PATH);
            $cleanCurrentPath = (string)preg_replace('#^/(?:tr|en|de|fr|es|it)(?=/|$)#', '', (string)parse_url($currentUri, PHP_URL_PATH));
            $cleanCurrentPath = rtrim($cleanCurrentPath, '/') ?: '/';
            $cleanNavPath = (string)preg_replace('#^/(?:tr|en|de|fr|es|it)(?=/|$)#', '', $navPath);
            $cleanNavPath = rtrim($cleanNavPath, '/') ?: '/';
            $currentRouteName = (string)($currentRoute ?? ($current_route_name ?? ($routeName ?? '')));

            $isActive = false;
            if ($navRoute !== '' && $currentRouteName !== '') {
                if ($navRoute === 'forum.index' || $navRoute === 'home') {
                    $isActive = ($currentRouteName === 'forum.index' || $currentRouteName === 'home');
                } else {
                    $routePrefix = (string)preg_replace('/\.index$/', '', $navRoute);
                    $isActive = ($currentRouteName === $navRoute || str_starts_with($currentRouteName, $routePrefix . '.'));
                }
            } else {
                if ($cleanNavPath === '/') {
                    $isActive = ($cleanCurrentPath === '/');
                } else {
                    $isActive = ($cleanCurrentPath === $cleanNavPath || str_starts_with($cleanCurrentPath, $cleanNavPath . '/'));
                }
            }
            $hasChildren = !empty($navItem['children']) && is_array($navItem['children']);
            ?>
            <?php if ($hasChildren): ?>
                <div class="dropdown" data-nav-item-id="<?= sanitize($navRoute ?: $cleanNavPath) ?>">
                    <button type="button" class="dropdown-toggle site-header__nav-link <?= $isActive ? 'site-header__nav-link--active' : '' ?>" <?= $isActive ? 'aria-current="page"' : '' ?> data-nav-item-id="<?= sanitize($navRoute ?: $cleanNavPath) ?>" data-nav-route="<?= sanitize($navRoute) ?>" data-nav-path="<?= sanitize($cleanNavPath) ?>" aria-expanded="false" aria-haspopup="true">
                        <?php if ($navIcon !== ''): ?>
                            <i class="<?= sanitize(normalize_fa_icon($navIcon)) ?> text-[11px] <?= $isActive ? 'text-primary' : 'text-dim' ?>"></i>
                        <?php endif; ?>
                        <span><?= sanitize($navLabel) ?></span>
                        <i class="fa-solid fa-chevron-down text-[9px] text-dim ml-0.5"></i>
                    </button>
                    <div class="dropdown-menu">
                        <?php foreach ($navItem['children'] as $child): ?>
                            <?php
                            $childUrl = (string)($child['url'] ?? '#');
                            $childLabel = !empty($child['label_key']) ? __((string)$child['label_key']) : (string)($child['label'] ?? '');
                            $childIcon = (string)($child['icon'] ?? '');
                            ?>
                            <a href="<?= sanitize(url($childUrl)) ?>" class="dropdown-item">
                                <?php if ($childIcon !== ''): ?>
                                    <i class="<?= sanitize(normalize_fa_icon($childIcon)) ?> text-xs"></i>
                                <?php endif; ?>
                                <span><?= sanitize($childLabel) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= sanitize(url($navUrl)) ?>"
                   class="site-header__nav-link <?= $isActive ? 'site-header__nav-link--active' : '' ?>"
                   <?= $isActive ? 'aria-current="page"' : '' ?>
                   data-nav-item-id="<?= sanitize($navRoute ?: $cleanNavPath) ?>"
                   data-nav-route="<?= sanitize($navRoute) ?>"
                   data-nav-path="<?= sanitize($cleanNavPath) ?>">
                    <?php if ($navIcon !== ''): ?>
                        <i class="<?= sanitize(normalize_fa_icon($navIcon)) ?> text-[11px] <?= $isActive ? 'text-primary' : 'text-dim' ?>"></i>
                    <?php endif; ?>
                    <span><?= sanitize($navLabel) ?></span>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <div class="site-header__utilities<?= $showHeaderUtilities ? '' : ' hidden' ?>">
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

        <button type="button" id="mobile-menu-toggle" class="site-header__mobile-toggle" aria-label="<?= sanitize((string)__('theme.header.toggle_mobile_menu')) ?>" aria-expanded="false" aria-controls="mobile-nav-menu">
            <i class="fa-solid fa-bars text-base"></i>
        </button>
    </div>
</div>
