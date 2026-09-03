<?php

declare(strict_types=1);

$reorderAjaxUrl = route('admin.categories.reorder_ajax');
$rootOptionLabel = htmlspecialchars(__('admin.modules.categories.root_option'));
?>

<div class="space-y-6 max-w-7xl mx-auto" data-sortable-container data-reorder-url="<?= htmlspecialchars($reorderAjaxUrl, ENT_QUOTES, 'UTF-8') ?>">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-dark-surface border border-dark-border/60 rounded-2xl p-6 shadow-sm">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-brand-600 flex items-center justify-center text-white text-xl shadow-lg shadow-brand-600/30 shrink-0">
                <i class="fa-solid fa-folder-tree"></i>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-white tracking-tight m-0 flex items-center gap-2">
                    <span><?= htmlspecialchars(__('admin.modules.categories.title'), ENT_QUOTES, 'UTF-8') ?></span>
                </h1>
                <p class="text-xs text-dark-muted m-0 mt-1"><?= htmlspecialchars(__('admin.modules.categories.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <a href="<?= route('admin.categories.add') ?>" class="bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl flex items-center gap-2 transition-all shadow-md shadow-brand-600/30 no-underline">
                <i class="fa-solid fa-plus"></i>
                <span><?= htmlspecialchars(__('admin.common.create'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
    </div>

    <div class="bg-dark-surface/60 border border-dark-border/60 rounded-2xl p-4 flex items-center gap-3 text-xs text-dark-muted shadow-inner">
        <div class="w-8 h-8 rounded-xl bg-brand-500/10 text-brand-400 flex items-center justify-center text-sm shrink-0">
            <i class="fa-solid fa-lightbulb"></i>
        </div>
        <div class="space-y-0.5">
            <span class="font-bold text-dark-text block"><?= htmlspecialchars(__('admin.modules.categories.usage_tip'), ENT_QUOTES, 'UTF-8') ?>:</span>
            <span><?= htmlspecialchars(__('admin.modules.categories.usage_help'), ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    </div>

    <div>
        <?= $tableHtml ?? '' ?>
    </div>
</div>

<template id="categoryTreeOptionsTemplate">
    <option value="0"><?= $rootOptionLabel ?></option>
    <?php if (!empty($categories)): ?>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c->id ?>"><?= htmlspecialchars($c->name) ?></option>
        <?php endforeach; ?>
    <?php endif; ?>
</template>
