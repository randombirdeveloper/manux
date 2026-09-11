<?php

declare(strict_types=1);

?>
<div class="space-y-6">
    
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-gauge text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.dashboard.title'), ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
            <p class="text-xs text-dark-muted m-0 mt-1"><?= htmlspecialchars(__('admin.dashboard.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="flex items-center gap-3">
            <a href="<?= route('admin.topics') ?>" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-4 py-2 rounded-full shadow-lg shadow-brand-600/30 flex items-center gap-2 transition-all">
                <i class="fa-solid fa-plus"></i>
                <span><?= htmlspecialchars(__('admin.dashboard.create_new'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
    </div>

    
    <?php \App\View\ViewRenderer::include(__DIR__ . '/partials/stat_cards.php', get_defined_vars()); ?>

    
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <?php \App\View\ViewRenderer::include(__DIR__ . '/partials/system_health.php', get_defined_vars()); ?>
        <?php \App\View\ViewRenderer::include(__DIR__ . '/partials/recent_threads.php', get_defined_vars()); ?>
    </div>

    
    <?php \App\View\ViewRenderer::include(__DIR__ . '/partials/recent_members.php', get_defined_vars()); ?>
</div>
