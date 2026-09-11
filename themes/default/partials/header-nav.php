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
$currentUserAvatar = (string)($_SESSION['avatar'] ?? ($_SESSION['user']['avatar'] ?? ''));
$userInitials = mb_strtoupper(mb_substr($currentUsername !== '' ? $currentUsername : 'M', 0, 2, 'UTF-8'), 'UTF-8');
$unreadNotificationsCount = (int)($unreadNotificationsCount ?? 0);
$isAdmin = !empty($_SESSION['is_admin'])
    || !empty($_SESSION['user']['is_admin'])
    || (($_SESSION['role'] ?? ($_SESSION['user']['role'] ?? '')) === 'admin');
?>
<div class="site-header__inner">
    <div class="site-header__brand">
        <a href="<?= htmlspecialchars(route('forum.index')) ?>" class="site-header__brand no-underline" aria-label="<?= htmlspecialchars($logoText) ?>">
            <?php if (!empty($logoSrc)): ?>
                <img src="<?= htmlspecialchars(url($logoSrc)) ?>" alt="<?= htmlspecialchars($logoText) ?>" class="site-header__brand-logo" />
            <?php else: ?>
                <div class="site-header__brand-mark" aria-hidden="true">
                    <i class="<?= htmlspecialchars(normalize_fa_icon($logoIcon, 'fa-comments')) ?>"></i>
                </div>
            <?php endif; ?>
            <span class="site-header__brand-title">
                <?= htmlspecialchars($logoText) ?><span class="text-primary">.</span>
            </span>
        </a>
    </div>

    <form action="<?= htmlspecialchars(function_exists('route') ? route('search.results') : url('/search')) ?>" method="get" class="site-header__search" role="search">
        <i class="fa-solid fa-magnifying-glass site-header__search-icon" aria-hidden="true"></i>
        <input type="search" name="q" id="global-search-input" class="site-header__search-input" placeholder="<?= htmlspecialchars((string)__('theme.header.search_placeholder')) ?>" autocomplete="off" />
        <kbd class="site-header__search-kbd">/</kbd>
    </form>

    <div class="site-header__utilities">
        <nav class="navbar site-header__nav" role="navigation" aria-label="<?= htmlspecialchars((string)__('components.navbar.name')) ?>">
            <?php foreach ($primaryNav as $navItem): ?>
                <?php
                $navUrl = (string)($navItem['url'] ?? '/');
                $navLabel = !empty($navItem['label_key']) ? __((string)$navItem['label_key']) : (string)($navItem['label'] ?? '');
                $navIcon = (string)($navItem['icon'] ?? '');
                $isActive = ($navUrl === '/' && ($currentUri === '/' || $currentUri === ''))
                    || ($navUrl !== '/' && str_starts_with($currentUri, $navUrl));
                $hasChildren = !empty($navItem['children']) && is_array($navItem['children']);
                ?>
                <?php if ($hasChildren): ?>
                    <div class="dropdown">
                        <button type="button" class="dropdown-toggle site-header__nav-link <?= $isActive ? 'site-header__nav-link--active' : '' ?>" aria-expanded="false" aria-haspopup="true">
                            <?php if ($navIcon !== ''): ?>
                                <i class="<?= htmlspecialchars(normalize_fa_icon($navIcon)) ?> text-[11px] <?= $isActive ? 'text-primary' : 'text-dim' ?>"></i>
                            <?php endif; ?>
                            <span><?= htmlspecialchars($navLabel) ?></span>
                            <i class="fa-solid fa-chevron-down text-[9px] text-dim ml-0.5"></i>
                        </button>
                        <div class="dropdown-menu">
                            <?php foreach ($navItem['children'] as $child): ?>
                                <?php
                                $childUrl = (string)($child['url'] ?? '#');
                                $childLabel = !empty($child['label_key']) ? __((string)$child['label_key']) : (string)($child['label'] ?? '');
                                $childIcon = (string)($child['icon'] ?? '');
                                ?>
                                <a href="<?= htmlspecialchars(url($childUrl)) ?>" class="dropdown-item">
                                    <?php if ($childIcon !== ''): ?>
                                        <i class="<?= htmlspecialchars(normalize_fa_icon($childIcon)) ?> text-xs"></i>
                                    <?php endif; ?>
                                    <span><?= htmlspecialchars($childLabel) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="<?= htmlspecialchars(url($navUrl)) ?>"
                       class="site-header__nav-link <?= $isActive ? 'site-header__nav-link--active' : '' ?>">
                        <?php if ($navIcon !== ''): ?>
                            <i class="<?= htmlspecialchars(normalize_fa_icon($navIcon)) ?> text-[11px] <?= $isActive ? 'text-primary' : 'text-dim' ?>"></i>
                        <?php endif; ?>
                        <span><?= htmlspecialchars($navLabel) ?></span>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>

        <button type="button" id="theme-toggle" class="theme-toggle" aria-label="<?= htmlspecialchars((string)__('theme.header.toggle_theme')) ?>">
            <i class="fa-solid fa-sun theme-toggle__icon-sun text-xs"></i>
            <i class="fa-solid fa-moon theme-toggle__icon-moon text-xs"></i>
        </button>



        <?php if ($currentUserId > 0): ?>
            <?php if (!empty($utilityConfig['notifications'])): ?>
                <a href="<?= htmlspecialchars(route('notifications.index')) ?>" class="btn btn--ghost btn--icon relative" title="<?= htmlspecialchars(__('notifications.center.title')) ?>" aria-label="<?= htmlspecialchars((string)__('theme.header.notifications')) ?>">
                    <i class="fa-regular fa-bell text-sm"></i>
                    <?php if ($unreadNotificationsCount > 0): ?>
                        <span class="notification-indicator"></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>

            <?php if (!empty($utilityConfig['account_menu'])): ?>
                <div class="dropdown" id="header-user-dropdown">
                    <button type="button" class="user-chip-btn dropdown-toggle" aria-expanded="false" aria-haspopup="true" id="user-menu-button">
                        <?php if ($currentUserAvatar !== ''): ?>
                            <img src="<?= htmlspecialchars($currentUserAvatar) ?>" alt="<?= htmlspecialchars($currentUsername) ?>" class="user-chip-btn__avatar" />
                        <?php else: ?>
                            <div class="user-chip-btn__avatar-fallback">
                                <?= htmlspecialchars($userInitials) ?>
                            </div>
                        <?php endif; ?>
                        <span class="user-chip-btn__name">
                            <?= htmlspecialchars($currentUsername) ?>
                        </span>
                        <i class="fa-solid fa-chevron-down text-[9px] text-dim ml-0.5"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu--right w-52" aria-labelledby="user-menu-button">
                        <div class="dropdown-header">
                            <span class="font-bold text-white block truncate"><?= htmlspecialchars($currentUsername) ?></span>
                        </div>
                        <a href="<?= htmlspecialchars(route('user.profile', ['username' => $currentUsername, 'id' => (string)$currentUserId])) ?>" class="dropdown-item">
                            <i class="fa-solid fa-user text-xs"></i>
                            <span><?= htmlspecialchars((string)__('theme.header.profile')) ?></span>
                        </a>
                        <a href="<?= htmlspecialchars((function_exists('route') ? route('user.profile', ['username' => $currentUsername, 'id' => (string)$currentUserId]) : url('/profile/' . $currentUserId)) . '#tab-settings') ?>" class="dropdown-item">
                            <i class="fa-solid fa-gear text-xs"></i>
                            <span><?= htmlspecialchars((string)__('theme.header.settings')) ?></span>
                        </a>
                        <a href="<?= htmlspecialchars(route('notifications.index')) ?>" class="dropdown-item">
                            <i class="fa-regular fa-bell text-xs"></i>
                            <span><?= htmlspecialchars((string)__('notifications.center.title')) ?></span>
                            <?php if ($unreadNotificationsCount > 0): ?>
                                <span class="badge badge--primary ml-auto"><?= $unreadNotificationsCount ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="<?= htmlspecialchars(route('bookmarks.index')) ?>" class="dropdown-item">
                            <i class="fa-regular fa-bookmark text-xs"></i>
                            <span><?= htmlspecialchars((string)__('theme.header.bookmarks')) ?></span>
                        </a>
                        <a href="<?= htmlspecialchars(route('subscriptions.index')) ?>" class="dropdown-item">
                            <i class="fa-solid fa-bell text-xs"></i>
                            <span><?= htmlspecialchars((string)__('theme.header.subscriptions')) ?></span>
                        </a>
                        <?php if ($isAdmin): ?>
                            <div class="dropdown-divider"></div>
                            <a href="<?= htmlspecialchars(function_exists('route') ? route('admin.dashboard') : url('/admin')) ?>" class="dropdown-item" hx-boost="false">
                                <i class="fa-solid fa-shield-halved text-xs text-primary"></i>
                                <span><?= htmlspecialchars((string)__('theme.header.admin_cp')) ?></span>
                            </a>
                        <?php endif; ?>
                        <div class="dropdown-divider"></div>
                        <form action="<?= htmlspecialchars(route('logout')) ?>" method="post" class="p-0 m-0" hx-boost="false">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(function_exists('csrf_token') ? csrf_token() : '') ?>" />
                            <button type="submit" class="dropdown-item dropdown-item--danger">
                                <i class="fa-solid fa-right-from-bracket text-xs"></i>
                                <span><?= htmlspecialchars((string)__('theme.header.logout')) ?></span>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="site-header__auth-buttons">
                <a href="<?= htmlspecialchars(route('login')) ?>" class="btn btn--ghost btn--sm">
                    <i class="fa-solid fa-right-to-bracket mr-1 text-[11px]"></i><?= htmlspecialchars(__('components.navbar.login')) ?>
                </a>
                <a href="<?= htmlspecialchars(route('register')) ?>" class="btn btn--primary btn--sm">
                    <i class="fa-solid fa-user-plus text-[11px] mr-1"></i><?= htmlspecialchars(__('components.navbar.register')) ?>
                </a>
            </div>
        <?php endif; ?>

        <button type="button" id="mobile-search-toggle" class="site-header__mobile-search-toggle site-header__mobile-toggle" aria-label="<?= htmlspecialchars((string)__('theme.header.search_placeholder')) ?>" aria-expanded="false" aria-controls="mobile-search-bar">
            <i class="fa-solid fa-magnifying-glass text-sm"></i>
        </button>

        <button type="button" id="mobile-menu-toggle" class="site-header__mobile-toggle" aria-label="<?= htmlspecialchars((string)__('theme.header.toggle_mobile_menu')) ?>" aria-expanded="false" aria-controls="mobile-nav-menu">
            <i class="fa-solid fa-bars text-base"></i>
        </button>
    </div>
</div>
