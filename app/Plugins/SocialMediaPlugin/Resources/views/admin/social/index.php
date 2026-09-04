<?php

declare(strict_types=1);

$addUrl = route('admin.social.add');
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-share-nodes text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.social.title'), ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
            <p class="text-xs text-dark-muted m-0 mt-1"><?= htmlspecialchars(__('admin.modules.social.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div>
            <a href="<?= $addUrl ?>" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-4 py-2.5 rounded-xl flex items-center gap-2 transition-all no-underline shadow-md shadow-brand-600/30">
                <i class="fa-solid fa-plus"></i>
                <span><?= htmlspecialchars(__('admin.modules.social.add_link'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
    </div>

    <?php if (empty($socialLinks)): ?>
        <div class="bg-dark-surface border border-dark-border rounded-xl p-12 text-center shadow-md">
            <div class="w-16 h-16 rounded-full bg-brand-600/10 border border-brand-600/20 flex items-center justify-center text-brand-400 mx-auto mb-4 text-2xl">
                <i class="fa-solid fa-share-nodes"></i>
            </div>
            <h3 class="text-white font-bold text-base m-0 mb-1"><?= htmlspecialchars(__('admin.modules.social.no_links'), ENT_QUOTES, 'UTF-8') ?></h3>
            <p class="text-dark-muted text-xs m-0 mb-6"><?= htmlspecialchars(__('admin.modules.social.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
            <a href="<?= $addUrl ?>" class="inline-flex items-center gap-2 bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-5 py-2.5 rounded-xl transition-all no-underline">
                <i class="fa-solid fa-plus"></i>
                <span><?= htmlspecialchars(__('admin.modules.social.add_link'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
    <?php else: ?>
        <div class="bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md" data-sortable-container data-reorder-url="<?= htmlspecialchars(route('admin.social.reorder_ajax'), ENT_QUOTES, 'UTF-8') ?>">
            <div class="flex items-center justify-between mb-4 border-b border-dark-border/60 pb-3">
                <h3 class="text-sm font-bold text-white m-0 flex items-center gap-2">
                    <i class="fa-solid fa-list-ol text-brand-500"></i>
                    <span><?= htmlspecialchars(__('admin.modules.social.active_links'), ENT_QUOTES, 'UTF-8') ?> (<?= count($socialLinks) ?>)</span>
                </h3>
            </div>
            <?= $tableHtml ?>
        </div>
    <?php endif; ?>
</div>
