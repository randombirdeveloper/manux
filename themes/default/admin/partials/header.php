<?php

declare(strict_types=1);

?>

<header class="h-16 bg-dark-surface border-b border-dark-border px-4 md:px-6 flex items-center justify-between sticky top-0 z-40 gap-4">
    <div class="flex items-center gap-3 flex-1 min-w-0 h-10">
        
        <button type="button" id="sidebar-toggle-header" title="<?= sanitize(__('admin.header.toggle_sidebar')) ?>" class="w-10 h-10 rounded-xl aspect-square text-dark-muted hover:text-white border border-dark-border bg-dark-bg hover:bg-dark-hover transition-all flex items-center justify-center flex-shrink-0 p-0">
            <i class="fa-solid fa-bars text-base"></i>
        </button>

        
        <div class="w-full flex-1 flex items-center h-10 relative" id="global-search-container" data-search-url="<?= function_exists('route') ? route('admin.search.live') : admin_url('search/live') ?>">
            <div class="relative w-full h-10 flex items-center">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none z-10">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input type="text" name="q" id="global-search-input" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="global-search-results" placeholder="<?= sanitize(__('admin.header.search_placeholder')) ?>" autocomplete="off" class="w-full h-10 bg-dark-bg border border-dark-border rounded-xl pl-10 pr-16 text-sm text-white placeholder:text-dark-muted focus:border-brand-600 outline-none transition-all box-border flex items-center">
                <span class="absolute right-3 top-1/2 -translate-y-1/2 hidden sm:flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-dark-surface border border-dark-border text-[10px] font-mono text-dark-muted pointer-events-none select-none">
                    <?= sanitize('Ctrl+K') ?>
                </span>
            </div>

            
            <div id="global-search-results" role="listbox" aria-live="polite" class="hidden absolute top-12 left-0 right-0 z-50 bg-dark-surface border border-dark-border rounded-xl shadow-2xl shadow-black/80 overflow-hidden max-h-96 overflow-y-auto backdrop-blur-md transition-all">
                
            </div>
        </div>
    </div>

    <div class="flex items-center gap-2.5 md:gap-3 flex-shrink-0 h-10">
        
        <?php
        $currentAdminLocale = \App\Domain\LocaleContext::get() ?: ($_SESSION['locale'] ?? 'tr');
        $supportedAdminLangs = supported_languages($currentAdminLocale);
        $currentAdminLang = $supportedAdminLangs[$currentAdminLocale] ?? current_language();
        ?>
        <div class="relative" id="header-language-container">
            <button type="button" id="header-language-toggle" aria-label="<?= sanitize(__('admin.header.language_select')) ?>" aria-expanded="false" aria-controls="header-language-dropdown" class="w-10 h-10 rounded-xl border border-dark-border bg-dark-bg hover:bg-dark-hover text-dark-muted hover:text-white flex items-center justify-center transition-all relative flex-shrink-0 cursor-pointer" title="<?= sanitize(__('admin.header.language_select')) ?>">
                <img src="<?= sanitize($currentAdminLang['flag']) ?>" class="w-5 h-3.5 object-cover rounded-sm shadow-sm" alt="<?= sanitize(__('admin.header.flag_alt')) ?>" />
            </button>
            <div id="header-language-dropdown" class="hidden absolute right-0 top-12 w-44 z-50 bg-dark-surface border border-dark-border rounded-xl shadow-2xl p-1.5 space-y-1 backdrop-blur-md transition-all">
                <?php foreach ($supportedAdminLangs as $code => $lang): ?>
                    <a href="<?= sanitize($lang['url']) ?>" class="flex items-center justify-between gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold <?= !empty($lang['is_active']) ? 'bg-brand-600/15 text-brand-400' : 'text-white hover:bg-dark-hover' ?> transition-colors no-underline">
                        <span class="flex items-center gap-2.5">
                            <img src="<?= sanitize($lang['flag']) ?>" class="w-5 h-3.5 object-cover rounded-sm shadow-sm" alt="<?= sanitize($lang['name']) ?>" />
                            <span><?= sanitize($lang['name']) ?></span>
                        </span>
                        <?php if (!empty($lang['is_active'])): ?><i class="fa-solid fa-check text-[10px] text-brand-500"></i><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php
        $headerUnreadNotifCount = (int)($headerUnreadNotifCount ?? 0);
        $headerUnreadMsgCount = (int)($headerUnreadMsgCount ?? 0);
        ?>

        
        <div class="relative" id="header-messages-container" data-conversations-url="<?= route('api.v1.get.conversations') ?>" data-conversations-mark-all-url="<?= route('api.v1.post.conversations.mark_all_read') ?>" data-view-message-url="<?= route('admin.private_messages.view', ['id' => 0]) ?>">
            <button type="button" id="header-messages-toggle" aria-label="<?= sanitize(__('admin.header.messages')) ?>" aria-expanded="false" aria-controls="header-messages-dropdown" class="w-10 h-10 rounded-xl border border-dark-border bg-dark-bg hover:bg-dark-hover text-dark-muted hover:text-white flex items-center justify-center transition-all relative flex-shrink-0" title="<?= sanitize(__('admin.header.messages')) ?>">
                <i class="fa-solid fa-envelope text-base"></i>
                <span id="header-messages-badge" class="w-4 h-4 bg-brand-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center absolute -top-1 -right-1 shadow-md shadow-brand-600/40 <?= $headerUnreadMsgCount === 0 ? 'hidden' : '' ?>"><?= $headerUnreadMsgCount ?></span>
            </button>

            
            <div id="header-messages-dropdown" class="hidden absolute right-0 top-12 w-[calc(100vw-2rem)] sm:w-96 max-w-sm z-50 bg-dark-surface border border-dark-border rounded-xl shadow-2xl shadow-black/80 overflow-hidden backdrop-blur-md transition-all">
                <div class="flex items-center justify-between px-4 py-3 border-b border-dark-border bg-black/20">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-envelope text-brand-600 text-xs"></i>
                        <h4 class="text-xs font-bold text-white uppercase tracking-wider m-0"><?= sanitize(__('admin.popover.private_messages')) ?></h4>
                        <span id="header-messages-unread-count" class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-brand-600/15 text-brand-400 border border-brand-600/30"><?= $headerUnreadMsgCount ?> <?= sanitize(__('admin.popover.unread', ['count' => ''])) ?></span>
                    </div>
                    <button type="button" id="header-messages-mark-all" class="text-[11px] font-semibold text-dark-muted hover:text-brand-600 transition-colors"><?= sanitize(__('admin.popover.mark_all_read')) ?></button>
                </div>
                <div id="header-messages-list" class="divide-y divide-dark-border max-h-80 overflow-y-auto">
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
                <div class="p-2.5 bg-black/30 border-t border-dark-border text-center">
                    <a href="<?= route('admin.private_messages') ?>" class="block w-full py-2 px-3 rounded-lg text-xs font-semibold text-white bg-dark-bg hover:bg-dark-hover border border-dark-border text-center transition-all no-underline">
                        <?= sanitize(__('admin.popover.view_all_messages')) ?> <i class="fa-solid fa-arrow-right text-[10px] ml-1 text-dark-muted"></i>
                    </a>
                </div>
            </div>
        </div>

        
        <div class="relative" id="header-notifications-container" data-notifications-url="<?= route('api.v1.get.notifications') ?>" data-notifications-mark-all-url="<?= route('api.v1.post.notifications.mark_all_read') ?>">
            <button type="button" id="header-notifications-toggle" aria-label="<?= sanitize(__('admin.header.notifications')) ?>" aria-expanded="false" aria-controls="header-notifications-dropdown" class="w-10 h-10 rounded-xl border border-dark-border bg-dark-bg hover:bg-dark-hover text-dark-muted hover:text-white flex items-center justify-center transition-all relative flex-shrink-0" title="<?= sanitize(__('admin.header.notifications')) ?>">
                <i class="fa-solid fa-bell text-base"></i>
                <span id="header-notifications-badge" class="w-4 h-4 bg-brand-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center absolute -top-1 -right-1 shadow-md shadow-brand-600/40 <?= $headerUnreadNotifCount === 0 ? 'hidden' : '' ?>"><?= $headerUnreadNotifCount ?></span>
            </button>

            
            <div id="header-notifications-dropdown" class="hidden absolute right-0 top-12 w-[calc(100vw-2rem)] sm:w-96 max-w-sm z-50 bg-dark-surface border border-dark-border rounded-xl shadow-2xl shadow-black/80 overflow-hidden backdrop-blur-md transition-all">
                <div class="flex items-center justify-between px-4 py-3 border-b border-dark-border bg-black/20">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-bell text-brand-600 text-xs"></i>
                        <h4 class="text-xs font-bold text-white uppercase tracking-wider m-0"><?= sanitize(__('admin.popover.notifications')) ?></h4>
                        <span id="header-notifications-unread-count" class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-brand-600/15 text-brand-400 border border-brand-600/30"><?= $headerUnreadNotifCount ?> <?= sanitize(__('admin.popover.unread', ['count' => ''])) ?></span>
                    </div>
                    <button type="button" id="header-notifications-mark-all" class="text-[11px] font-semibold text-dark-muted hover:text-brand-600 transition-colors"><?= sanitize(__('admin.popover.mark_all_read')) ?></button>
                </div>
                <div id="header-notifications-list" class="divide-y divide-dark-border max-h-80 overflow-y-auto">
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
                <div class="p-2.5 bg-black/30 border-t border-dark-border text-center">
                    <a href="<?= route('notifications.index') ?>" class="block w-full py-2 px-3 rounded-lg text-xs font-semibold text-white bg-dark-bg hover:bg-dark-hover border border-dark-border text-center transition-all no-underline">
                        <?= sanitize(__('admin.popover.view_all_notifications')) ?> <i class="fa-solid fa-arrow-right text-[10px] ml-1 text-dark-muted"></i>
                    </a>
                </div>
            </div>
        </div>

        <button type="button" data-theme-customizer-toggle id="btn-open-theme-customizer" aria-label="<?= sanitize(__('admin.nav.themes')) ?>" class="w-10 h-10 rounded-xl border border-dark-border bg-dark-bg hover:bg-dark-hover text-dark-muted hover:text-white flex items-center justify-center transition-all relative flex-shrink-0 cursor-pointer" title="<?= sanitize(__('admin.nav.themes')) ?>">
            <i class="fa-solid fa-palette text-base"></i>
        </button>

        <?php
        $currentUsername = sanitize($_SESSION['user']['username'] ?? $_SESSION['admin_username'] ?? __('admin.header.default_user_name'));
        $currentEmail = sanitize($_SESSION['user']['email'] ?? '');
        $userInitials = mb_strtoupper(mb_substr($currentUsername, 0, 2, 'UTF-8'), 'UTF-8');
        ?>
        <div class="relative pl-2 border-l border-dark-border h-10 flex items-center" id="header-user-container">
            <button type="button" id="header-user-toggle" aria-label="<?= sanitize(__('admin.header.user_menu')) ?>" aria-expanded="false" aria-controls="header-user-dropdown" class="flex items-center gap-2.5 px-2.5 py-1 rounded-xl border border-dark-border bg-dark-bg hover:bg-dark-hover transition-all outline-none cursor-pointer h-10 flex-shrink-0">
                <div class="w-7 h-7 rounded-lg bg-brand-600 flex items-center justify-center text-[11px] font-bold text-white shadow-md flex-shrink-0">
                    <?= $userInitials ?>
                </div>
                <div class="hidden sm:flex items-center gap-2 text-left">
                    <span class="text-xs font-semibold text-white truncate max-w-[120px]"><?= $currentUsername ?></span>
                    <i class="fa-solid fa-chevron-down text-[10px] text-dark-muted transition-transform duration-200" id="header-user-chevron"></i>
                </div>
            </button>

            <div id="header-user-dropdown" class="hidden absolute right-0 top-12 w-64 z-50 bg-dark-surface border border-dark-border rounded-xl shadow-2xl shadow-black/80 overflow-hidden backdrop-blur-md transition-all">
                <div class="p-3.5 border-b border-dark-border bg-black/20 flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-brand-600 flex items-center justify-center text-xs font-bold text-white shadow-md flex-shrink-0">
                        <?= $userInitials ?>
                    </div>
                    <div class="overflow-hidden">
                        <h4 class="text-xs font-bold text-white m-0 truncate"><?= $currentUsername ?></h4>
                        <p class="text-[11px] text-dark-muted m-0 truncate"><?= $currentEmail ?></p>
                        <span class="inline-block mt-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-brand-600/15 text-brand-400 border border-brand-600/30 uppercase"><?= sanitize(__('admin.modules.roles.super_admin')) ?></span>
                    </div>
                </div>

                <div class="p-1.5 space-y-0.5">
                    <a href="<?= route('forum.index') ?>" target="_blank" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium text-dark-muted hover:text-white hover:bg-dark-hover transition-colors no-underline">
                        <i class="fa-solid fa-arrow-up-right-from-square text-brand-500 w-4 text-center"></i>
                        <span><?= sanitize(__('admin.header.view_site')) ?></span>
                    </a>
                    <button type="button" data-theme-customizer-toggle class="w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium text-dark-muted hover:text-white hover:bg-dark-hover transition-colors no-underline text-left bg-transparent border-none cursor-pointer">
                        <i class="fa-solid fa-palette text-amber-400 w-4 text-center"></i>
                        <span><?= sanitize(__('admin.nav.themes')) ?></span>
                    </button>
                    <a href="<?= route('admin.settings') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium text-dark-muted hover:text-white hover:bg-dark-hover transition-colors no-underline">
                        <i class="fa-solid fa-sliders text-indigo-400 w-4 text-center"></i>
                        <span><?= sanitize(__('admin.nav.settings')) ?></span>
                    </a>
                    <a href="<?= route('admin.roles') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium text-dark-muted hover:text-white hover:bg-dark-hover transition-colors no-underline">
                        <i class="fa-solid fa-user-shield text-emerald-400 w-4 text-center"></i>
                        <span><?= sanitize(__('admin.nav.roles')) ?></span>
                    </a>
                </div>

                
                <div class="p-1.5 border-t border-dark-border bg-black/20">
                    <a href="<?= route('admin.logout') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold text-rose-400 hover:text-white hover:bg-rose-600/20 transition-colors no-underline">
                        <i class="fa-solid fa-right-from-bracket w-4 text-center"></i>
                        <span><?= sanitize(__('admin.header.sign_out')) ?></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>
