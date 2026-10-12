<?php

declare(strict_types=1);

$primaryNav = header_config()->getPrimaryNav();
$currentUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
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
?>
<nav id="mobile-nav-menu" class="mobile-nav-menu hidden" role="navigation" aria-label="<?= sanitize((string)__('theme.mobile_menu')) ?>">
    <form action="<?= sanitize(route('search.results')) ?>" method="get" class="site-header__search" role="search">
        <i class="fa-solid fa-magnifying-glass site-header__search-icon" aria-hidden="true"></i>
        <input type="search" name="q" class="site-header__search-input" placeholder="<?= sanitize((string)__('theme.header.search_placeholder')) ?>" autocomplete="off" />
    </form>

    <div>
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
            <a href="<?= sanitize(url($navUrl)) ?>"
               class="mobile-nav-link <?= $isActive ? 'mobile-nav-link--active' : '' ?>"
               <?= $isActive ? 'aria-current="page"' : '' ?>
               data-nav-item-id="<?= sanitize($navRoute ?: $cleanNavPath) ?>"
               data-nav-route="<?= sanitize($navRoute) ?>"
               data-nav-path="<?= sanitize($cleanNavPath) ?>">
                <?php if ($navIcon !== ''): ?>
                    <i class="fa-solid <?= sanitize($navIcon) ?> text-xs <?= $isActive ? 'text-primary' : 'text-dim' ?>"></i>
                <?php endif; ?>
                <span><?= sanitize($navLabel) ?></span>
            </a>
            <?php if ($hasChildren): ?>
                <div class="mobile-nav-sublist">
                    <?php foreach ($navItem['children'] as $child): ?>
                        <?php
                        $childUrl = (string)($child['url'] ?? '#');
                        $childLabel = !empty($child['label_key']) ? __((string)$child['label_key']) : (string)($child['label'] ?? '');
                        $childIcon = (string)($child['icon'] ?? '');
                        ?>
                        <a href="<?= sanitize(url($childUrl)) ?>" class="mobile-nav-link text-xs">
                            <?php if ($childIcon !== ''): ?>
                                <i class="fa-solid <?= sanitize($childIcon) ?> text-[10px]"></i>
                            <?php endif; ?>
                            <span><?= sanitize($childLabel) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>

    <div class="mobile-nav-divider mobile-nav-divider--theme">
        <button type="button"
                class="mobile-nav-link mobile-nav-link--theme w-full text-left"
                data-theme-customizer-toggle
                aria-label="<?= sanitize((string)__('admin.theme_widget.title')) ?>"
                aria-expanded="false"
                aria-controls="theme-customizer-panel">
            <i class="fa-solid fa-palette text-xs text-primary" aria-hidden="true"></i>
            <span class="flex-1"><?= sanitize((string)__('admin.theme_widget.title')) ?></span>
            <i class="fa-solid fa-chevron-right text-[10px] text-muted mobile-nav-link__arrow" aria-hidden="true"></i>
        </button>

        <?php if ($currentUserId > 0): ?>
            <div class="mobile-nav-divider pt-2 mt-2">
                <div class="flex items-center gap-3 py-2">
                <?php if ($currentUserAvatar !== ''): ?>
                    <img src="<?= sanitize($currentUserAvatar) ?>" alt="<?= sanitize($currentUsername) ?>" class="avatar avatar-sm object-cover" />
                <?php else: ?>
                    <div class="avatar-fallback avatar-fallback--sm">
                        <?= sanitize($userInitials) ?>
                    </div>
                <?php endif; ?>
                <div class="min-w-0 flex-1">
                    <span class="text-xs font-bold text-white block truncate"><?= sanitize($currentUsername) ?></span>
                </div>
            </div>

            <div>
                <a href="<?= sanitize(route('user.profile', ['username' => $currentUsername, 'id' => (string)$currentUserId])) ?>" class="mobile-nav-link">
                    <i class="fa-solid fa-user text-xs"></i>
                    <span><?= sanitize((string)__('theme.header.profile')) ?></span>
                </a>
                <a href="<?= sanitize(route('user.settings.index')) ?>" class="mobile-nav-link">
                    <i class="fa-solid fa-gear text-xs"></i>
                    <span><?= sanitize((string)__('theme.header.settings')) ?></span>
                </a>
                <a href="<?= sanitize(route('notifications.index')) ?>" class="mobile-nav-link justify-between">
                    <div class="flex items-center gap-2">
                        <i class="fa-regular fa-bell text-xs"></i>
                        <span><?= sanitize((string)__('notifications.center.title')) ?></span>
                    </div>
                    <?php if ($unreadNotificationsCount > 0): ?>
                        <span class="badge badge--primary"><?= $unreadNotificationsCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= sanitize(route('messages.index')) ?>" class="mobile-nav-link">
                    <i class="fa-regular fa-envelope text-xs"></i>
                    <span><?= sanitize((string)__('theme.header.messages')) ?></span>
                </a>
                <a href="<?= sanitize(route('bookmarks.index')) ?>" class="mobile-nav-link">
                    <i class="fa-regular fa-bookmark text-xs"></i>
                    <span><?= sanitize((string)__('theme.header.bookmarks')) ?></span>
                </a>
                <a href="<?= sanitize(route('subscriptions.index')) ?>" class="mobile-nav-link">
                    <i class="fa-solid fa-bell text-xs"></i>
                    <span><?= sanitize((string)__('theme.header.subscriptions')) ?></span>
                </a>
                <?= \App\View\SlotRegistry::render('header.user_dropdown_items', [
                    'is_admin' => $isAdmin,
                    'locale' => $currentLocale,
                    'mobile' => true,
                ]) ?>
                <?php if ($isAdmin): ?>
                    <a href="<?= sanitize(function_exists('route') ? route('admin.path') : admin_url()) ?>" class="mobile-nav-link text-primary" hx-boost="false" data-full-navigation="true" data-no-boost="true">
                        <i class="fa-solid fa-shield-halved text-xs"></i>
                        <span><?= sanitize((string)__('theme.header.admin_cp')) ?></span>
                    </a>
                <?php endif; ?>
                <form action="<?= sanitize(route('logout')) ?>" method="post" class="p-0 m-0 pt-1" hx-boost="false">
                    <input type="hidden" name="_token" value="<?= sanitize(function_exists('csrf_token') ? csrf_token() : '') ?>" />
                    <input type="hidden" name="csrf_token" value="<?= sanitize(function_exists('csrf_token') ? csrf_token() : '') ?>" />
                    <button type="submit" class="mobile-nav-link text-danger w-full bg-transparent border-none cursor-pointer text-left">
                        <i class="fa-solid fa-right-from-bracket text-xs"></i>
                        <span><?= sanitize((string)__('theme.header.logout')) ?></span>
                    </button>
                </form>
            </div>
            </div>
        <?php else: ?>
            <div class="mobile-nav-divider pt-2 mt-2 flex items-center gap-2">
                <a href="<?= sanitize(route('login')) ?>" class="btn btn--ghost btn--sm flex-1 text-center">
                    <i class="fa-solid fa-right-to-bracket text-xs mr-1"></i>
                    <span><?= sanitize(__('components.navbar.login')) ?></span>
                </a>
                <a href="<?= sanitize(route('register')) ?>" class="btn btn--primary btn--sm flex-1 text-center">
                    <i class="fa-solid fa-user-plus text-xs mr-1"></i>
                    <span><?= sanitize(__('components.navbar.register')) ?></span>
                </a>
            </div>
        <?php endif; ?>
    </div>
</nav>
