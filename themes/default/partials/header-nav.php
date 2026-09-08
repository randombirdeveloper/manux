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
?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
    <div class="flex items-center gap-6 shrink-0">
        <a href="<?= htmlspecialchars(route('forum.index')) ?>" class="site-logo flex items-center gap-3 group no-underline hover:no-underline select-none" aria-label="<?= htmlspecialchars($logoText) ?>">
            <?php if (!empty($logoSrc)): ?>
                <img src="<?= htmlspecialchars(url($logoSrc)) ?>" alt="<?= htmlspecialchars($logoText) ?>" class="h-10 w-auto object-contain" />
            <?php else: ?>
                <div class="site-logo-icon w-10 h-10 rounded-xl bg-brand-600 flex items-center justify-center text-white shadow-lg shadow-brand-600/35 border border-white/20 shrink-0 group-hover:scale-105 group-hover:shadow-brand-600/50 transition-all" aria-hidden="true">
                    <i class="fa-solid <?= htmlspecialchars($logoIcon) ?> text-lg"></i>
                </div>
            <?php endif; ?>
            <div class="leading-none">
                <span class="text-xl font-extrabold font-heading text-white tracking-tight group-hover:text-brand-600 transition-colors flex items-center gap-0.5 no-underline">
                    <?= htmlspecialchars($logoText) ?><span class="text-brand-600">.</span>
                </span>
                <?php if ($logoSubtitle !== ''): ?>
                    <span class="text-[9px] uppercase font-bold tracking-widest text-dark-dim block mt-0.5 no-underline">
                        <?= htmlspecialchars($logoSubtitle) ?>
                    </span>
                <?php endif; ?>
            </div>
        </a>
    </div>

    <div class="flex items-center gap-3">
        <nav class="navbar site-header__nav hidden md:flex items-center gap-1" role="navigation" aria-label="<?= htmlspecialchars((string)__('components.navbar.name')) ?>">
            <?php foreach ($primaryNav as $navItem): ?>
                <?php
                $navUrl = (string)($navItem['url'] ?? '/');
                $navLabel = !empty($navItem['label_key']) ? __((string)$navItem['label_key']) : (string)($navItem['label'] ?? '');
                $navIcon = (string)($navItem['icon'] ?? '');
                $isActive = ($navUrl === '/' && ($currentUri === '/' || $currentUri === ''))
                    || ($navUrl !== '/' && str_starts_with($currentUri, $navUrl));
                ?>
                <a href="<?= htmlspecialchars(url($navUrl)) ?>" 
                   class="px-3.5 py-2 rounded-lg text-xs font-semibold transition-all flex items-center gap-2 <?= $isActive ? 'text-white bg-dark-hover border-b-2 border-brand-600 shadow-sm' : 'text-dark-muted hover:text-white hover:bg-dark-hover' ?>">
                    <?php if ($navIcon !== ''): ?>
                        <i class="fa-solid <?= htmlspecialchars($navIcon) ?> text-[11px] <?= $isActive ? 'text-brand-600' : 'text-dark-dim' ?>"></i>
                    <?php endif; ?>
                    <span><?= htmlspecialchars($navLabel) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if (!empty($utilityConfig['language_selector'])): ?>
            <div class="hidden md:block h-5 w-px bg-white/10 mx-1"></div>
            <div class="flex items-center bg-dark-bg border border-white/10 rounded-lg p-0.5 text-[11px] font-bold" aria-label="<?= htmlspecialchars(__('admin.header.language_select')) ?>">
                <?php foreach (supported_languages($currentLocale) as $lang): ?>
                    <a href="<?= htmlspecialchars($lang['url']) ?>" class="px-2 py-1 rounded transition-colors <?= !empty($lang['is_active']) ? 'bg-brand-600 text-white shadow-sm shadow-brand-600/25' : 'text-dark-muted hover:text-white' ?>"><?= htmlspecialchars($lang['label']) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($currentUserId > 0): ?>
            <?php if (!empty($utilityConfig['notifications'])): ?>
                <a href="<?= htmlspecialchars(route('notifications.index')) ?>" class="relative p-2 rounded-lg text-dark-muted hover:text-white hover:bg-dark-hover transition-colors" title="<?= htmlspecialchars(__('notifications.center.title')) ?>">
                    <i class="fa-regular fa-bell text-sm"></i>
                    <?php if ($unreadNotificationsCount > 0): ?>
                        <span class="absolute top-1 right-1 w-2 h-2 rounded-full bg-brand-600 ring-2 ring-dark-surface"></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>

            <?php if (!empty($utilityConfig['account_menu'])): ?>
                <a href="<?= htmlspecialchars(route('user.profile', ['username' => $currentUsername, 'id' => (string)$currentUserId])) ?>" class="flex items-center gap-2.5 pl-1.5 pr-3 py-1 rounded-xl bg-dark-surface hover:bg-dark-hover border border-white/10 hover:border-white/15 transition-all group">
                    <?php if ($currentUserAvatar !== ''): ?>
                        <img src="<?= htmlspecialchars($currentUserAvatar) ?>" alt="<?= htmlspecialchars($currentUsername) ?>" class="w-7 h-7 rounded-lg object-cover" />
                    <?php else: ?>
                        <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-brand-600/30 to-dark-border text-brand-500 font-bold flex items-center justify-center text-[10px]">
                            <?= htmlspecialchars($userInitials) ?>
                        </div>
                    <?php endif; ?>
                    <span class="text-xs font-semibold text-white group-hover:text-brand-600 transition-colors max-w-[120px] truncate">
                        <?= htmlspecialchars($currentUsername) ?>
                    </span>
                </a>
            <?php endif; ?>
        <?php else: ?>
            <div class="flex items-center gap-2">
                <a href="<?= htmlspecialchars(route('login')) ?>" class="text-xs font-semibold text-dark-muted hover:text-white px-3 py-2 rounded-lg hover:bg-dark-hover transition-colors">
                    <i class="fa-solid fa-right-to-bracket mr-1 text-[11px]"></i><?= htmlspecialchars(__('components.navbar.login')) ?>
                </a>
                <a href="<?= htmlspecialchars(route('register')) ?>" class="text-xs font-bold text-white bg-gradient-to-r from-brand-600 to-brand-700 hover:from-brand-700 hover:to-rose-900 px-4 py-2 rounded-lg shadow-md shadow-brand-600/25 hover:shadow-brand-600/40 transition-all flex items-center gap-1.5">
                    <i class="fa-solid fa-user-plus text-[11px]"></i><?= htmlspecialchars(__('components.navbar.register')) ?>
                </a>
            </div>
        <?php endif; ?>

        <button type="button" id="mobile-menu-toggle" class="md:hidden p-2 rounded-lg text-dark-muted hover:text-white hover:bg-dark-hover transition-colors" aria-label="<?= htmlspecialchars((string)__('admin.header.toggle_sidebar')) ?>" aria-expanded="false" aria-controls="mobile-nav-menu">
            <i class="fa-solid fa-bars text-base"></i>
        </button>
    </div>
</div>
