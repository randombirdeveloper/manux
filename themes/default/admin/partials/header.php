<?php

declare(strict_types=1);

?>

<header class="admin-header">
    <div class="admin-header__left">
        <button type="button" id="sidebar-toggle-header" title="<?= sanitize(__('admin.header.toggle_sidebar')) ?>" class="admin-icon-button rounded-xl">
            <i class="fa-solid fa-bars text-base"></i>
        </button>

        <div class="admin-header__search" id="global-search-container" data-search-url="<?= function_exists('route') ? route('admin.search.live') : admin_url('search/live') ?>">
            <button type="button" id="admin-search-trigger" class="admin-search-trigger" aria-label="<?= sanitize(__('admin.header.search_placeholder')) ?>" aria-haspopup="dialog" aria-expanded="false" aria-controls="admin-search-modal">
                <span class="admin-search-trigger__icon">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <span class="admin-search-trigger__text"><?= sanitize(__('admin.header.search_placeholder')) ?></span>
                <span class="admin-search-trigger__kbd">
                    <kbd class="admin-search-kbd"><?= sanitize(__('admin.header.search_shortcut')) ?></kbd>
                </span>
            </button>
        </div>
    </div>

    <div class="admin-header__right">
        <?php
        $currentAdminLocale = \App\Domain\LocaleContext::get() ?: ($_SESSION['locale'] ?? 'tr');
        $supportedAdminLangs = supported_languages($currentAdminLocale);
        $currentAdminLang = $supportedAdminLangs[$currentAdminLocale] ?? current_language();
        ?>
        <div class="relative" id="header-language-container">
            <button type="button" id="header-language-toggle" aria-label="<?= sanitize(__('admin.header.language_select')) ?>" aria-expanded="false" aria-controls="header-language-dropdown" class="admin-icon-button cursor-pointer" title="<?= sanitize(__('admin.header.language_select')) ?>">
                <span class="text-xs font-mono font-bold tracking-wider text-white"><?= strtoupper(sanitize((string)$currentAdminLocale)) ?></span>
            </button>
            <div id="header-language-dropdown" class="admin-popover admin-popover--lang hidden">
                <div class="space-y-1">
                    <?php foreach ($supportedAdminLangs as $code => $lang): ?>
                        <a href="<?= sanitize($lang['url']) ?>" class="flex items-center justify-between gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold <?= !empty($lang['is_active']) ? 'bg-brand-600/15 text-brand-400' : 'text-white hover:bg-dark-hover' ?> transition-colors no-underline">
                            <span class="flex items-center gap-2.5">
                                <span class="w-7 h-5 rounded flex items-center justify-center text-[10px] font-mono font-bold bg-dark-bg text-dark-muted border border-dark-border"><?= strtoupper(sanitize((string)$code)) ?></span>
                                <span><?= sanitize($lang['name']) ?></span>
                            </span>
                            <?php if (!empty($lang['is_active'])): ?><i class="fa-solid fa-check text-[10px] text-brand-500"></i><?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <?php
        $headerUnreadNotifCount = (int)($headerUnreadNotifCount ?? 0);
        $headerUnreadMsgCount = (int)($headerUnreadMsgCount ?? 0);
        ?>

        <div class="relative" id="header-messages-container" data-conversations-url="<?= route('api.v1.get.conversations') ?>" data-conversations-mark-all-url="<?= route('api.v1.post.conversations.mark_all_read') ?>" data-view-message-url="<?= route('admin.private_messages.view', ['id' => 0]) ?>">
            <button type="button" id="header-messages-toggle" aria-label="<?= sanitize(__('admin.header.messages')) ?>" aria-expanded="false" aria-controls="header-messages-dropdown" class="admin-icon-button relative" title="<?= sanitize(__('admin.header.messages')) ?>">
                <i class="fa-solid fa-envelope text-base"></i>
                <span id="header-messages-badge" class="admin-header-badge <?= $headerUnreadMsgCount === 0 ? 'hidden' : '' ?>"><?= $headerUnreadMsgCount ?></span>
            </button>

            <div id="header-messages-dropdown" class="admin-popover admin-popover--header-menu hidden">
                <div class="admin-popover__header">
                    <div class="admin-popover__title-wrap">
                        <i class="fa-solid fa-envelope text-brand-600 text-xs"></i>
                        <h4 class="admin-popover__title"><?= sanitize(__('admin.popover.private_messages')) ?></h4>
                        <span id="header-messages-unread-count" class="admin-popover__badge"><?= $headerUnreadMsgCount ?> <?= sanitize(__('admin.popover.unread', ['count' => ''])) ?></span>
                    </div>
                    <button type="button" id="header-messages-mark-all" class="admin-popover__mark-btn"><?= sanitize(__('admin.popover.mark_all_read')) ?></button>
                </div>
                <div id="header-messages-list" class="admin-popover__list">
                    <div class="p-4 space-y-3 header-dropdown-skeleton">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg skeleton-loading shrink-0"></div>
                            <div class="flex-1 space-y-1.5">
                                <div class="h-3 w-3/4 skeleton-loading"></div>
                                <div class="h-2.5 w-1/2 skeleton-loading"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="admin-popover__footer">
                    <a href="<?= route('admin.private_messages') ?>" class="admin-popover__view-all">
                        <?= sanitize(__('admin.popover.view_all_messages')) ?> <i class="fa-solid fa-arrow-right text-[10px] ml-1"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="relative" id="header-notifications-container" data-notifications-url="<?= route('api.v1.get.notifications') ?>" data-notifications-mark-all-url="<?= route('api.v1.post.notifications.mark_all_read') ?>">
            <button type="button" id="header-notifications-toggle" aria-label="<?= sanitize(__('admin.header.notifications')) ?>" aria-expanded="false" aria-controls="header-notifications-dropdown" class="admin-icon-button relative" title="<?= sanitize(__('admin.header.notifications')) ?>">
                <i class="fa-solid fa-bell text-base"></i>
                <span id="header-notifications-badge" class="admin-header-badge <?= $headerUnreadNotifCount === 0 ? 'hidden' : '' ?>"><?= $headerUnreadNotifCount ?></span>
            </button>

            <div id="header-notifications-dropdown" class="admin-popover admin-popover--header-menu hidden">
                <div class="admin-popover__header">
                    <div class="admin-popover__title-wrap">
                        <i class="fa-solid fa-bell text-brand-600 text-xs"></i>
                        <h4 class="admin-popover__title"><?= sanitize(__('admin.popover.notifications')) ?></h4>
                        <span id="header-notifications-unread-count" class="admin-popover__badge"><?= $headerUnreadNotifCount ?> <?= sanitize(__('admin.popover.unread', ['count' => ''])) ?></span>
                    </div>
                    <button type="button" id="header-notifications-mark-all" class="admin-popover__mark-btn"><?= sanitize(__('admin.popover.mark_all_read')) ?></button>
                </div>
                <div id="header-notifications-list" class="admin-popover__list">
                    <div class="p-4 space-y-3 header-dropdown-skeleton">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg skeleton-loading shrink-0"></div>
                            <div class="flex-1 space-y-1.5">
                                <div class="h-3 w-3/4 skeleton-loading"></div>
                                <div class="h-2.5 w-1/2 skeleton-loading"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="admin-popover__footer">
                    <a href="<?= route('notifications.index') ?>" class="admin-popover__view-all">
                        <?= sanitize(__('admin.popover.view_all_notifications')) ?> <i class="fa-solid fa-arrow-right text-[10px] ml-1"></i>
                    </a>
                </div>
            </div>
        </div>

        <button type="button" data-theme-customizer-toggle id="btn-open-theme-customizer" aria-label="<?= sanitize(__('admin.nav.themes')) ?>" class="admin-icon-button admin-theme-trigger cursor-pointer" title="<?= sanitize(__('admin.nav.themes')) ?>">
            <i class="fa-solid fa-palette text-base"></i>
        </button>

        <?php
        $rawCurrentUsername = (string)($_SESSION['user']['username'] ?? $_SESSION['user']['user_name'] ?? $_SESSION['username'] ?? $_SESSION['user_name'] ?? $_SESSION['admin_username'] ?? __('admin.header.default_user_name'));
        $currentUsername = sanitize($rawCurrentUsername);
        $currentEmail = sanitize((string)($_SESSION['user']['email'] ?? ''));
        $userInitials = sanitize(mb_strtoupper(mb_substr($rawCurrentUsername, 0, 2, 'UTF-8'), 'UTF-8'));
        $rawAvatarUrl = function_exists('current_user_avatar') ? current_user_avatar() : \App\Http\Helpers\WebAuthHelper::getUserAvatar();
        $userAvatarUrl = sanitize((string)$rawAvatarUrl);
        $userAvatarBtnHtml = $userAvatarUrl !== ''
            ? "<img src=\"{$userAvatarUrl}\" alt=\"{$currentUsername}\" class=\"w-full h-full object-cover rounded-lg admin-avatar\" data-no-data-saver=\"true\" />"
            : $userInitials;
        $userAvatarDropHtml = $userAvatarUrl !== ''
            ? "<img src=\"{$userAvatarUrl}\" alt=\"{$currentUsername}\" class=\"w-full h-full object-cover rounded-xl admin-avatar\" data-no-data-saver=\"true\" />"
            : $userInitials;
        ?>
        <div class="relative pl-2 border-l border-dark-border h-10 flex items-center" id="header-user-container">
            <button type="button" id="header-user-toggle" aria-label="<?= sanitize(__('admin.header.user_menu')) ?>" aria-expanded="false" aria-controls="header-user-dropdown" class="admin-user-button">
                <div class="admin-user-button__avatar overflow-hidden"><?= $userAvatarBtnHtml ?></div>
                <div class="hidden sm:flex items-center gap-2 text-left">
                    <span class="admin-user-button__name"><?= $currentUsername ?></span>
                    <i class="fa-solid fa-chevron-down admin-user-button__chevron" id="header-user-chevron"></i>
                </div>
            </button>

            <div id="header-user-dropdown" class="admin-popover admin-popover--user hidden">
                <div class="admin-user-dropdown__header">
                    <div class="admin-user-dropdown__avatar overflow-hidden"><?= $userAvatarDropHtml ?></div>
                    <div class="admin-user-dropdown__info">
                        <h4 class="admin-user-dropdown__name"><?= $currentUsername ?></h4>
                        <p class="admin-user-dropdown__email"><?= $currentEmail ?></p>
                        <span class="admin-user-dropdown__role"><?= sanitize(__('admin.modules.roles.super_admin')) ?></span>
                    </div>
                </div>

                <div class="admin-user-dropdown__menu">
                    <a href="<?= route('forum.index') ?>" target="_blank" class="admin-user-dropdown__item">
                        <i class="fa-solid fa-arrow-up-right-from-square text-brand-500 w-4 text-center"></i>
                        <span><?= sanitize(__('admin.header.view_site')) ?></span>
                    </a>
                    <button type="button" data-theme-customizer-toggle class="admin-user-dropdown__item">
                        <i class="fa-solid fa-palette text-amber-400 w-4 text-center"></i>
                        <span><?= sanitize(__('admin.nav.themes')) ?></span>
                    </button>
                    <a href="<?= route('admin.settings') ?>" class="admin-user-dropdown__item">
                        <i class="fa-solid fa-sliders text-indigo-400 w-4 text-center"></i>
                        <span><?= sanitize(__('admin.nav.settings')) ?></span>
                    </a>
                    <a href="<?= route('admin.roles') ?>" class="admin-user-dropdown__item">
                        <i class="fa-solid fa-user-shield text-emerald-400 w-4 text-center"></i>
                        <span><?= sanitize(__('admin.nav.roles')) ?></span>
                    </a>
                </div>

                <div class="admin-user-dropdown__footer">
                    <a href="<?= route('admin.logout') ?>" class="admin-user-dropdown__logout">
                        <i class="fa-solid fa-right-from-bracket w-4 text-center"></i>
                        <span><?= sanitize(__('admin.header.sign_out')) ?></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>
<?php \App\Core\FileLoader::include(__DIR__ . '/search-modal.php'); ?>
