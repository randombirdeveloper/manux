<!-- Top Navigation Header -->
<header class="h-16 bg-dark-surface border-b border-dark-border px-4 md:px-6 flex items-center justify-between sticky top-0 z-40 gap-4">
    <div class="flex items-center gap-3 flex-1 min-w-0 h-10">
        <!-- Persistent Sidebar Toggle Button (Harmonized rounded-xl Radius & 40px Height) -->
        <button type="button" id="sidebar-toggle-header" title="Toggle Sidebar Navigation" class="w-10 h-10 rounded-xl aspect-square text-dark-muted hover:text-white border border-dark-border bg-dark-bg hover:bg-dark-hover transition-all flex items-center justify-center flex-shrink-0 p-0">
            <i class="fa-solid fa-bars text-base"></i>
        </button>

        <!-- Full-Width 100% Search Input Container with AJAX Live Search Dropdown -->
        <div class="w-full flex-1 flex items-center h-10 relative" id="global-search-container">
            <div class="relative w-full h-10 flex items-center">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none z-10">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input type="text" name="q" id="global-search-input" placeholder="<?= __('admin.header.search_placeholder') ?>" autocomplete="off" class="w-full h-10 bg-dark-bg border border-dark-border rounded-xl pl-10 pr-4 text-sm text-white placeholder:text-dark-muted focus:border-brand-600 outline-none transition-all box-border flex items-center">
            </div>

            <!-- AJAX Live Search Results Dropdown Slot -->
            <div id="global-search-results" class="hidden absolute top-12 left-0 right-0 z-50 bg-dark-surface border border-dark-border rounded-xl shadow-2xl shadow-black/80 overflow-hidden max-h-96 overflow-y-auto backdrop-blur-md transition-all">
                <!-- Dynamically populated via AJAX in admin.js -->
            </div>
        </div>
    </div>

    <div class="flex items-center gap-2.5 md:gap-3 flex-shrink-0 h-10">
        <!-- Private Messages Interactive Popover -->
        <div class="relative" id="header-messages-container">
            <button type="button" id="header-messages-toggle" class="w-10 h-10 rounded-xl border border-dark-border bg-dark-bg hover:bg-dark-hover text-dark-muted hover:text-white flex items-center justify-center transition-all relative flex-shrink-0" title="<?= __('admin.header.messages') ?>">
                <i class="fa-solid fa-envelope text-base"></i>
                <span id="header-messages-badge" class="w-4 h-4 bg-brand-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center absolute -top-1 -right-1 shadow-md shadow-brand-600/40">3</span>
            </button>

            <!-- Messages Popover Panel -->
            <div id="header-messages-dropdown" class="hidden absolute right-0 top-12 w-80 sm:w-96 z-50 bg-dark-surface border border-dark-border rounded-xl shadow-2xl shadow-black/80 overflow-hidden backdrop-blur-md transition-all">
                <div class="flex items-center justify-between px-4 py-3 border-b border-dark-border bg-black/20">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-envelope text-brand-600 text-xs"></i>
                        <h4 class="text-xs font-bold text-white uppercase tracking-wider m-0"><?= __('admin.popover.private_messages') ?></h4>
                        <span id="header-messages-unread-count" class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-brand-600/15 text-brand-400 border border-brand-600/30">3 <?= __('admin.popover.unread', ['count' => '']) ?></span>
                    </div>
                    <button type="button" id="header-messages-mark-all" class="text-[11px] font-semibold text-dark-muted hover:text-brand-600 transition-colors"><?= __('admin.popover.mark_all_read') ?></button>
                </div>
                <div id="header-messages-list" class="divide-y divide-dark-border max-h-80 overflow-y-auto">
                    <!-- Populated dynamically via JavaScript -->
                </div>
                <div class="p-2.5 bg-black/30 border-t border-dark-border text-center">
                    <a href="<?= route('admin.private_messages') ?>" class="block w-full py-2 px-3 rounded-lg text-xs font-semibold text-white bg-dark-bg hover:bg-dark-hover border border-dark-border text-center transition-all no-underline">
                        <?= __('admin.popover.view_all_messages') ?> <i class="fa-solid fa-arrow-right text-[10px] ml-1 text-dark-muted"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Notifications Interactive Popover -->
        <div class="relative" id="header-notifications-container">
            <button type="button" id="header-notifications-toggle" class="w-10 h-10 rounded-xl border border-dark-border bg-dark-bg hover:bg-dark-hover text-dark-muted hover:text-white flex items-center justify-center transition-all relative flex-shrink-0" title="<?= __('admin.header.notifications') ?>">
                <i class="fa-solid fa-bell text-base"></i>
                <span id="header-notifications-badge" class="w-4 h-4 bg-brand-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center absolute -top-1 -right-1 shadow-md shadow-brand-600/40">5</span>
            </button>

            <!-- Notifications Popover Panel -->
            <div id="header-notifications-dropdown" class="hidden absolute right-0 top-12 w-80 sm:w-96 z-50 bg-dark-surface border border-dark-border rounded-xl shadow-2xl shadow-black/80 overflow-hidden backdrop-blur-md transition-all">
                <div class="flex items-center justify-between px-4 py-3 border-b border-dark-border bg-black/20">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-bell text-brand-600 text-xs"></i>
                        <h4 class="text-xs font-bold text-white uppercase tracking-wider m-0"><?= __('admin.popover.notifications') ?></h4>
                        <span id="header-notifications-unread-count" class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-brand-600/15 text-brand-400 border border-brand-600/30">5 <?= __('admin.popover.unread', ['count' => '']) ?></span>
                    </div>
                    <button type="button" id="header-notifications-mark-all" class="text-[11px] font-semibold text-dark-muted hover:text-brand-600 transition-colors"><?= __('admin.popover.mark_all_read') ?></button>
                </div>
                <div id="header-notifications-list" class="divide-y divide-dark-border max-h-80 overflow-y-auto">
                    <!-- Populated dynamically via JavaScript -->
                </div>
                <div class="p-2.5 bg-black/30 border-t border-dark-border text-center">
                    <a href="<?= route('admin.private_messages') ?>" class="block w-full py-2 px-3 rounded-lg text-xs font-semibold text-white bg-dark-bg hover:bg-dark-hover border border-dark-border text-center transition-all no-underline">
                        <?= __('admin.popover.view_all_notifications') ?> <i class="fa-solid fa-arrow-right text-[10px] ml-1 text-dark-muted"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- User Profile Dropdown Container -->
        <div class="relative pl-2 border-l border-dark-border h-10 flex items-center" id="header-user-container">
            <button type="button" id="header-user-toggle" class="flex items-center gap-2.5 px-2.5 py-1 rounded-xl border border-dark-border bg-dark-bg hover:bg-dark-hover transition-all outline-none cursor-pointer h-10 flex-shrink-0">
                <div class="w-7 h-7 rounded-lg bg-brand-600 flex items-center justify-center text-[11px] font-bold text-white shadow-md flex-shrink-0">
                    SA
                </div>
                <div class="hidden sm:flex items-center gap-2 text-left">
                    <span class="text-xs font-semibold text-white truncate max-w-[120px]">Admin User</span>
                    <i class="fa-solid fa-chevron-down text-[10px] text-dark-muted transition-transform duration-200" id="header-user-chevron"></i>
                </div>
            </button>

            <!-- User Profile Dropdown Menu -->
            <div id="header-user-dropdown" class="hidden absolute right-0 top-12 w-64 z-50 bg-dark-surface border border-dark-border rounded-xl shadow-2xl shadow-black/80 overflow-hidden backdrop-blur-md transition-all">
                <!-- User Info Header Box -->
                <div class="p-3.5 border-b border-dark-border bg-black/20 flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-brand-600 flex items-center justify-center text-xs font-bold text-white shadow-md flex-shrink-0">
                        SA
                    </div>
                    <div class="overflow-hidden">
                        <h4 class="text-xs font-bold text-white m-0 truncate">Admin User</h4>
                        <p class="text-[11px] text-dark-muted m-0 truncate">admin@enterprise.local</p>
                        <span class="inline-block mt-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-brand-600/15 text-brand-400 border border-brand-600/30 uppercase"><?= __('admin.modules.roles.super_admin') ?></span>
                    </div>
                </div>

                <!-- Menu Links -->
                <div class="p-1.5 space-y-0.5">
                    <a href="<?= route('forum.index') ?>" target="_blank" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium text-dark-muted hover:text-white hover:bg-dark-hover transition-colors no-underline">
                        <i class="fa-solid fa-arrow-up-right-from-square text-brand-500 w-4 text-center"></i>
                        <span><?= __('admin.header.view_site') ?></span>
                    </a>
                    <a href="<?= route('admin.settings') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium text-dark-muted hover:text-white hover:bg-dark-hover transition-colors no-underline">
                        <i class="fa-solid fa-sliders text-indigo-400 w-4 text-center"></i>
                        <span><?= __('admin.nav.settings') ?></span>
                    </a>
                    <a href="<?= route('admin.roles') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium text-dark-muted hover:text-white hover:bg-dark-hover transition-colors no-underline">
                        <i class="fa-solid fa-user-shield text-emerald-400 w-4 text-center"></i>
                        <span><?= __('admin.nav.roles') ?></span>
                    </a>
                </div>

                <!-- Logout Action -->
                <div class="p-1.5 border-t border-dark-border bg-black/20">
                    <a href="<?= route('admin.logout') ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold text-rose-400 hover:text-white hover:bg-rose-600/20 transition-colors no-underline">
                        <i class="fa-solid fa-right-from-bracket w-4 text-center"></i>
                        <span><?= __('admin.header.sign_out') ?></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>
