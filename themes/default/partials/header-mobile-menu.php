<?php

declare(strict_types=1);

$primaryNav = header_config()->getPrimaryNav();
$currentUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
$currentUserId = (int)($currentUserId ?? (current_user_id() ?? 0));
$currentUsername = (string)($_SESSION['username'] ?? ($_SESSION['user']['username'] ?? ''));
$currentUserAvatar = (string)($_SESSION['avatar'] ?? ($_SESSION['user']['avatar'] ?? ''));
$userInitials = mb_strtoupper(mb_substr($currentUsername !== '' ? $currentUsername : 'M', 0, 2, 'UTF-8'), 'UTF-8');
$unreadNotificationsCount = (int)($unreadNotificationsCount ?? 0);
$isAdmin = !empty($_SESSION['is_admin'])
    || !empty($_SESSION['user']['is_admin'])
    || (($_SESSION['role'] ?? ($_SESSION['user']['role'] ?? '')) === 'admin');
?>
<nav id="mobile-nav-menu" class="mobile-nav-menu hidden" role="navigation" aria-label="<?= htmlspecialchars((string)__('theme.mobile_menu')) ?>">
    <form action="<?= htmlspecialchars(function_exists('route') ? route('search.results') : url('/search')) ?>" method="get" class="site-header__search" role="search">
        <i class="fa-solid fa-magnifying-glass site-header__search-icon" aria-hidden="true"></i>
        <input type="search" name="q" class="site-header__search-input" placeholder="<?= htmlspecialchars((string)__('theme.header.search_placeholder')) ?>" autocomplete="off" />
    </form>

    <div>
        <?php foreach ($primaryNav as $navItem): ?>
            <?php
            $navUrl = (string)($navItem['url'] ?? '/');
            $navLabel = !empty($navItem['label_key']) ? __((string)$navItem['label_key']) : (string)($navItem['label'] ?? '');
            $navIcon = (string)($navItem['icon'] ?? '');
            $isActive = ($navUrl === '/' && ($currentUri === '/' || $currentUri === ''))
                || ($navUrl !== '/' && str_starts_with($currentUri, $navUrl));
            $hasChildren = !empty($navItem['children']) && is_array($navItem['children']);
            ?>
            <a href="<?= htmlspecialchars(url($navUrl)) ?>"
               class="mobile-nav-link <?= $isActive ? 'mobile-nav-link--active' : '' ?>">
                <?php if ($navIcon !== ''): ?>
                    <i class="fa-solid <?= htmlspecialchars($navIcon) ?> text-xs <?= $isActive ? 'text-primary' : 'text-dim' ?>"></i>
                <?php endif; ?>
                <span><?= htmlspecialchars($navLabel) ?></span>
            </a>
            <?php if ($hasChildren): ?>
                <div class="mobile-nav-sublist">
                    <?php foreach ($navItem['children'] as $child): ?>
                        <?php
                        $childUrl = (string)($child['url'] ?? '#');
                        $childLabel = !empty($child['label_key']) ? __((string)$child['label_key']) : (string)($child['label'] ?? '');
                        $childIcon = (string)($child['icon'] ?? '');
                        ?>
                        <a href="<?= htmlspecialchars(url($childUrl)) ?>" class="mobile-nav-link text-xs">
                            <?php if ($childIcon !== ''): ?>
                                <i class="fa-solid <?= htmlspecialchars($childIcon) ?> text-[10px]"></i>
                            <?php endif; ?>
                            <span><?= htmlspecialchars($childLabel) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>

    <div class="border-t border-white/10 pt-2 mt-2">
        <div class="flex items-center justify-between py-2">
            <span class="text-xs text-muted"><?= htmlspecialchars((string)__('theme.header.toggle_theme')) ?></span>
            <button type="button" id="mobile-theme-toggle" class="theme-toggle" aria-label="<?= htmlspecialchars((string)__('theme.header.toggle_theme')) ?>">
                <i class="fa-solid fa-sun theme-toggle__icon-sun text-xs"></i>
                <i class="fa-solid fa-moon theme-toggle__icon-moon text-xs"></i>
            </button>
        </div>
        <div class="flex items-center justify-between py-2 border-t border-white/5">
            <span class="text-xs text-muted"><?= htmlspecialchars((string)__('admin.theme_widget.title')) ?></span>
            <button type="button" class="btn btn--ghost btn--icon btn--sm" data-theme-customizer-toggle aria-label="<?= htmlspecialchars((string)__('admin.theme_widget.title')) ?>" aria-expanded="false" aria-controls="theme-customizer-panel">
                <i class="fa-solid fa-palette text-xs"></i>
            </button>
        </div>

        <?php if ($currentUserId > 0): ?>
            <div class="flex items-center gap-3 py-2">
                <?php if ($currentUserAvatar !== ''): ?>
                    <img src="<?= htmlspecialchars($currentUserAvatar) ?>" alt="<?= htmlspecialchars($currentUsername) ?>" class="avatar avatar-sm object-cover" />
                <?php else: ?>
                    <div class="avatar-fallback avatar-fallback--sm">
                        <?= htmlspecialchars($userInitials) ?>
                    </div>
                <?php endif; ?>
                <div class="min-w-0 flex-1">
                    <span class="text-xs font-bold text-white block truncate"><?= htmlspecialchars($currentUsername) ?></span>
                </div>
            </div>

            <div>
                <a href="<?= htmlspecialchars(route('user.profile', ['username' => $currentUsername, 'id' => (string)$currentUserId])) ?>" class="mobile-nav-link">
                    <i class="fa-solid fa-user text-xs"></i>
                    <span><?= htmlspecialchars((string)__('theme.header.profile')) ?></span>
                </a>
                <a href="<?= htmlspecialchars((function_exists('route') ? route('user.profile', ['username' => $currentUsername, 'id' => (string)$currentUserId]) : url('/profile/' . $currentUserId)) . '#tab-settings') ?>" class="mobile-nav-link">
                    <i class="fa-solid fa-gear text-xs"></i>
                    <span><?= htmlspecialchars((string)__('theme.header.settings')) ?></span>
                </a>
                <a href="<?= htmlspecialchars(route('notifications.index')) ?>" class="mobile-nav-link justify-between">
                    <div class="flex items-center gap-2">
                        <i class="fa-regular fa-bell text-xs"></i>
                        <span><?= htmlspecialchars((string)__('notifications.center.title')) ?></span>
                    </div>
                    <?php if ($unreadNotificationsCount > 0): ?>
                        <span class="badge badge--primary"><?= $unreadNotificationsCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= htmlspecialchars(route('bookmarks.index')) ?>" class="mobile-nav-link">
                    <i class="fa-regular fa-bookmark text-xs"></i>
                    <span><?= htmlspecialchars((string)__('theme.header.bookmarks')) ?></span>
                </a>
                <a href="<?= htmlspecialchars(route('subscriptions.index')) ?>" class="mobile-nav-link">
                    <i class="fa-solid fa-bell text-xs"></i>
                    <span><?= htmlspecialchars((string)__('theme.header.subscriptions')) ?></span>
                </a>
                <?php if ($isAdmin): ?>
                    <a href="<?= htmlspecialchars(function_exists('route') ? route('admin.dashboard') : url('/admin')) ?>" class="mobile-nav-link text-primary">
                        <i class="fa-solid fa-shield-halved text-xs"></i>
                        <span><?= htmlspecialchars((string)__('theme.header.admin_cp')) ?></span>
                    </a>
                <?php endif; ?>
                <form action="<?= htmlspecialchars(route('logout')) ?>" method="post" class="p-0 m-0 pt-1">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(function_exists('csrf_token') ? csrf_token() : '') ?>" />
                    <button type="submit" class="mobile-nav-link text-danger w-full bg-transparent border-none cursor-pointer text-left">
                        <i class="fa-solid fa-right-from-bracket text-xs"></i>
                        <span><?= htmlspecialchars((string)__('theme.header.logout')) ?></span>
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div class="flex items-center gap-2 pt-2">
                <a href="<?= htmlspecialchars(route('login')) ?>" class="btn btn--ghost btn--sm flex-1 text-center">
                    <i class="fa-solid fa-right-to-bracket text-xs mr-1"></i>
                    <span><?= htmlspecialchars(__('components.navbar.login')) ?></span>
                </a>
                <a href="<?= htmlspecialchars(route('register')) ?>" class="btn btn--primary btn--sm flex-1 text-center">
                    <i class="fa-solid fa-user-plus text-xs mr-1"></i>
                    <span><?= htmlspecialchars(__('components.navbar.register')) ?></span>
                </a>
            </div>
        <?php endif; ?>
    </div>
</nav>
