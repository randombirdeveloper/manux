<?php

declare(strict_types=1);

?>
<div class="space-y-6">
    
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-gauge text-brand-600"></i>
                <span><?= sanitize(__('admin.dashboard.title')) ?></span>
            </h1>
            <p class="text-xs text-dark-muted m-0 mt-1"><?= sanitize(__('admin.dashboard.subtitle')) ?></p>
        </div>
        <div class="flex items-center gap-3">
            <a href="<?= route('admin.topics') ?>" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-4 py-2 rounded-full shadow-lg shadow-brand-600/30 flex items-center gap-2 transition-all">
                <i class="fa-solid fa-plus"></i>
                <span><?= sanitize(__('admin.dashboard.create_new')) ?></span>
            </a>
        </div>
    </div>

    
    <?php \App\Core\FileLoader::include('theme.default.admin_stat_cards', get_defined_vars()); ?>

    
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <?php \App\Core\FileLoader::include('theme.default.admin_system_health', get_defined_vars()); ?>
        <?php \App\Core\FileLoader::include('theme.default.admin_recent_threads', get_defined_vars()); ?>
    </div>

    
    <?php \App\Core\FileLoader::include('theme.default.admin_recent_members', get_defined_vars()); ?>
</div>
