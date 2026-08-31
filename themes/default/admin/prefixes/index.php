<?php

declare(strict_types=1);

?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-tags text-brand-600"></i>
                <span><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
            <p class="text-xs text-dark-muted mt-1 m-0">
                <?= htmlspecialchars(__('admin.modules.prefixes.subtitle'), ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>
        <a href="<?= $createUrl ?>" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-5 py-2.5 rounded-full flex items-center gap-2 transition-all cursor-pointer border-0 shadow-md shadow-brand-600/30 no-underline">
            <i class="fa-solid fa-plus"></i>
            <span><?= htmlspecialchars(__('admin.modules.prefixes.create_prefix'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-2xl overflow-hidden shadow-xl">
        <?= $tableHtml ?>
    </div>
</div>
