<!-- Sidebar (Classic DarkPan / HelpDesk Style) -->
<aside id="sidebar" class="fixed inset-y-0 left-0 -translate-x-full md:translate-x-0 md:static md:inset-auto w-64 bg-dark-surface border-r border-dark-border transition-all duration-300 flex flex-col z-50">
    <!-- Brand Header -->
    <div class="px-5 py-4 flex items-center justify-between border-b border-dark-border bg-black/20">
        <a href="<?= route('admin.dashboard') ?>" class="flex items-center gap-3 text-brand-600 font-bold text-xl no-underline tracking-wide">
            <i class="fa-solid fa-shield-halved text-2xl"></i>
            <span class="brand-text">DarkPan</span>
        </a>
        <button type="button" id="sidebar-toggle" class="text-dark-muted hover:text-white p-1 text-lg">
            <i class="fa-solid fa-bars"></i>
        </button>
    </div>

    <!-- User Profile Card in Sidebar -->
    <div class="px-5 py-4 border-b border-dark-border flex items-center gap-3 bg-white/[0.02]">
        <div class="w-11 h-11 rounded-full bg-gradient-to-tr from-brand-700 to-brand-500 border-2 border-brand-600 text-white font-bold flex items-center justify-center relative flex-shrink-0 shadow-lg shadow-brand-600/30">
            SA
            <span class="w-3 h-3 bg-emerald-500 border-2 border-dark-surface rounded-full absolute bottom-0 right-0"></span>
        </div>
        <div class="overflow-hidden user-profile-info">
            <h4 class="text-sm font-semibold text-white m-0 truncate">Admin User</h4>
            <p class="text-xs text-dark-muted m-0 truncate">Super Admin</p>
        </div>
    </div>

    <!-- Sidebar Navigation Menu -->
    <nav class="flex-1 px-3 py-4 overflow-y-auto space-y-1">
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 px-4 py-2"><?= __('admin.nav.general') ?></div>
        <a href="<?= route('admin.dashboard') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'dashboard' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
            <i class="fa-solid fa-chart-line w-5 text-center text-base"></i>
            <span><?= __('admin.nav.dashboard') ?></span>
        </a>
        <a href="<?= route('admin.ui_showcase') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'ui_showcase' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
            <i class="fa-solid fa-palette w-5 text-center text-base"></i>
            <span><?= __('admin.nav.ui_showcase') ?></span>
        </a>

        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 px-4 py-2 mt-4"><?= __('admin.nav.content') ?></div>
        <a href="<?= route('admin.categories') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'categories' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
            <i class="fa-solid fa-folder-tree w-5 text-center text-base"></i>
            <span><?= __('admin.nav.categories') ?></span>
        </a>
        <a href="<?= route('admin.topics') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'topics' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
            <i class="fa-solid fa-comments w-5 text-center text-base"></i>
            <span><?= __('admin.nav.topics') ?></span>
        </a>

        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 px-4 py-2 mt-4"><?= __('admin.nav.members') ?></div>
        <a href="<?= route('admin.members') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'members' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
            <i class="fa-solid fa-users w-5 text-center text-base"></i>
            <span><?= __('admin.nav.members_list') ?></span>
        </a>
        <a href="<?= route('admin.roles') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'roles' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
            <i class="fa-solid fa-user-shield w-5 text-center text-base"></i>
            <span><?= __('admin.nav.roles') ?></span>
        </a>

        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 px-4 py-2 mt-4"><?= __('admin.nav.appearance') ?></div>
        <a href="<?= route('admin.themes') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'themes' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
            <i class="fa-solid fa-masks-theater w-5 text-center text-base"></i>
            <span><?= __('admin.nav.themes') ?></span>
        </a>
        <a href="<?= route('admin.plugins') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'plugins' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
            <i class="fa-solid fa-puzzle-piece w-5 text-center text-base"></i>
            <span><?= __('admin.nav.plugins') ?></span>
        </a>

        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 px-4 py-2 mt-4"><?= __('admin.nav.system') ?></div>
        <a href="<?= route('admin.languages') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'languages' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
            <i class="fa-solid fa-language w-5 text-center text-base"></i>
            <span><?= __('admin.nav.languages') ?></span>
        </a>
        <a href="<?= route('admin.contact') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'contact' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
            <i class="fa-solid fa-headset w-5 text-center text-base"></i>
            <span><?= __('admin.nav.contact') ?></span>
        </a>
        <a href="<?= route('admin.social') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'social' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
            <i class="fa-solid fa-share-nodes w-5 text-center text-base"></i>
            <span><?= __('admin.nav.social') ?></span>
        </a>
        <a href="<?= route('admin.private_messages') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'private_messages' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
            <i class="fa-solid fa-paper-plane w-5 text-center text-base"></i>
            <span><?= __('admin.nav.private_messages') ?></span>
        </a>
        <a href="<?= route('admin.settings') ?>" class="flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all <?= ($activeRoute ?? '') === 'settings' ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
            <i class="fa-solid fa-sliders w-5 text-center text-base"></i>
            <span><?= __('admin.nav.settings') ?></span>
        </a>
    </nav>
</aside>
