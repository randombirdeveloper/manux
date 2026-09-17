<?php

declare(strict_types=1);

?>

<div class="space-y-6 max-w-4xl mx-auto">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-pen-to-square text-brand-600"></i>
                <span><?= sanitize($pageTitle) ?></span>
            </h1>
            <p class="text-xs text-dark-muted mt-1 m-0">
                <?= sanitize(__('admin.modules.prefixes.edit_subtitle', ['name' => $prefix->name ?? ''])) ?>
            </p>
        </div>
        <a href="<?= route('admin.prefixes') ?>" class="px-4 py-2 rounded-xl text-xs font-bold bg-dark-surface border border-dark-border text-dark-muted hover:text-white transition-all flex items-center gap-2 no-underline">
            <i class="fa-solid fa-arrow-left"></i>
            <span><?= sanitize(__('admin.common.back')) ?></span>
        </a>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-2xl p-6 shadow-xl">
        <?= $formHtml ?>
    </div>
</div>
