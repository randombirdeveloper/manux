<?php

declare(strict_types=1);

$activeTab = $activeTab ?? 'installed';
$tabs = [
    'installed' => ['label' => __('admin.modules.plugins.tab_installed'), 'icon' => 'fa-puzzle-piece'],
    'marketplace' => ['label' => __('admin.modules.plugins.tab_marketplace'), 'icon' => 'fa-store'],
    'updates' => ['label' => __('admin.modules.plugins.tab_updates'), 'icon' => 'fa-arrows-rotate', 'badge' => $updateCount ?? 0],
    'operations' => ['label' => __('admin.modules.plugins.tab_operations'), 'icon' => 'fa-clock-rotate-left'],
    'trust' => ['label' => __('admin.modules.plugins.tab_trust'), 'icon' => 'fa-shield-halved'],
    'connection' => ['label' => __('admin.modules.plugins.tab_connection'), 'icon' => 'fa-network-wired'],
];
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-puzzle-piece"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.plugins.title')) ?></span>
                </h1>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.plugins.add') ?>" class="admin-btn admin-btn--primary">
                <i class="fa-solid fa-plus"></i>
                <span><?= sanitize(__('admin.modules.plugins.install_plugin')) ?></span>
            </a>
        </div>
    </div>

    <div class="flex items-center gap-2 border-b border-dark-border mb-6 overflow-x-auto">
        <?php foreach ($tabs as $key => $tab): ?>
            <?php $isActive = $activeTab === $key; ?>
            <a href="<?= route('admin.plugins', ['tab' => $key]) ?>"
               class="px-4 py-2.5 font-medium text-sm rounded-t-lg transition-all flex items-center gap-2 no-underline border-b-2 -mb-px <?= $isActive ? 'border-brand-500 text-brand-400 bg-dark-bg/60 font-semibold' : 'border-transparent text-dark-muted hover:text-white hover:bg-dark-bg/30' ?>">
                <i class="fa-solid <?= sanitize($tab['icon']) ?>"></i>
                <span><?= sanitize($tab['label']) ?></span>
                <?php if (!empty($tab['badge']) && (int)$tab['badge'] > 0): ?>
                    <span class="px-1.5 py-0.2 bg-rose-500/20 text-rose-400 text-[10px] font-bold rounded-full border border-rose-500/30">
                        <?= (int)$tab['badge'] ?>
                    </span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="admin-tab-content">
        <?php
        $partialPath = __DIR__ . '/partials/tab_' . $activeTab . '.php';
if (file_exists($partialPath)) {
    \App\Core\FileLoader::include($partialPath, get_defined_vars());
} else {
    \App\Core\FileLoader::include(__DIR__ . '/partials/tab_installed.php', get_defined_vars());
}
?>
    </div>
</div>
