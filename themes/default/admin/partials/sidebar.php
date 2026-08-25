<?php
$navSections = [
    'general' => [
        ['route' => 'admin.dashboard', 'key' => 'dashboard', 'label' => 'admin.nav.dashboard', 'icon' => 'fa-chart-line'],
        ['route' => 'admin.ui_showcase', 'key' => 'ui_showcase', 'label' => 'admin.nav.ui_showcase', 'icon' => 'fa-palette'],
    ],
    'content' => [
        ['route' => 'admin.categories', 'key' => 'categories', 'label' => 'admin.nav.categories', 'icon' => 'fa-folder-tree'],
        ['route' => 'admin.topics', 'key' => 'topics', 'label' => 'admin.nav.topics', 'icon' => 'fa-comments'],
    ],
    'members' => [
        ['route' => 'admin.members', 'key' => 'members', 'label' => 'admin.nav.members_list', 'icon' => 'fa-users'],
        ['route' => 'admin.roles', 'key' => 'roles', 'label' => 'admin.nav.roles', 'icon' => 'fa-user-shield'],
    ],
    'appearance' => [
        ['route' => 'admin.themes', 'key' => 'themes', 'label' => 'admin.nav.themes', 'icon' => 'fa-masks-theater'],
        ['route' => 'admin.plugins', 'key' => 'plugins', 'label' => 'admin.nav.plugins', 'icon' => 'fa-puzzle-piece'],
    ],
    'system' => [
        ['route' => 'admin.languages', 'key' => 'languages', 'label' => 'admin.nav.languages', 'icon' => 'fa-language'],
        ['route' => 'admin.contact', 'key' => 'contact', 'label' => 'admin.nav.contact', 'icon' => 'fa-headset'],
        ['route' => 'admin.social', 'key' => 'social', 'label' => 'admin.nav.social', 'icon' => 'fa-share-nodes'],
        ['route' => 'admin.private_messages', 'key' => 'private_messages', 'label' => 'admin.nav.private_messages', 'icon' => 'fa-paper-plane'],
        ['route' => 'admin.settings', 'key' => 'settings', 'label' => 'admin.nav.settings', 'icon' => 'fa-sliders'],
    ],
];
?>
<!-- Sidebar (Classic DarkPan / HelpDesk Style) -->
<aside id="sidebar" class="fixed inset-y-0 left-0 -translate-x-full md:translate-x-0 md:static md:inset-auto w-64 bg-dark-surface border-r border-dark-border transition-all duration-300 flex flex-col z-50">
    <!-- Brand Header -->
    <div class="px-5 py-4 flex items-center justify-between border-b border-dark-border bg-black/20">
        <a href="<?= route('admin.dashboard') ?>" class="flex items-center gap-3 text-brand-600 font-bold text-xl no-underline tracking-wide">
            <span class="w-9 h-9 rounded-full bg-brand-600/15 border border-brand-600/30 flex items-center justify-center flex-shrink-0 text-brand-600 text-lg">
                <i class="fa-solid fa-shield-halved"></i>
            </span>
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
        <?php foreach ($navSections as $sectionKey => $items): ?>
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 px-4 py-2 <?= $sectionKey !== 'general' ? 'mt-4' : '' ?>">
                <?= __('admin.nav.' . $sectionKey) ?>
            </div>
            <?php foreach ($items as $item): ?>
                <?php $isActive = ($activeRoute ?? '') === $item['key']; ?>
                <a href="<?= route($item['route']) ?>" class="group flex items-center gap-3 px-3 py-2 rounded-full text-sm font-medium transition-all <?= $isActive ? 'bg-brand-600 text-white font-semibold shadow-lg shadow-brand-600/30' : 'text-dark-muted hover:bg-dark-hover hover:text-white' ?>">
                    <span class="w-8 h-8 rounded-full <?= $isActive ? 'bg-white/20 text-white' : 'bg-white/5 group-hover:bg-white/10 text-dark-muted group-hover:text-white border border-white/5' ?> flex items-center justify-center flex-shrink-0 text-xs transition-all">
                        <i class="fa-solid <?= $item['icon'] ?>"></i>
                    </span>
                    <span class="truncate"><?= __($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>
</aside>
