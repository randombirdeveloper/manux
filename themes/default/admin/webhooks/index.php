<?php

declare(strict_types=1);
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-satellite-dish text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.webhooks.title'), ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
        </div>
        <div class="flex items-center gap-3">
            <a href="<?= route('admin.webhook_deliveries') ?>" class="px-4 py-2.5 rounded-full text-xs font-semibold bg-dark-surface border border-dark-border text-dark-muted hover:text-white transition-all flex items-center gap-2 no-underline">
                <i class="fa-solid fa-list-check text-xs"></i>
                <span><?= htmlspecialchars(__('admin.modules.webhook_deliveries.title'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
            <a href="<?= route('admin.webhooks.add') ?>" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-5 py-2.5 rounded-full flex items-center gap-2 transition-all cursor-pointer no-underline shadow-md shadow-brand-600/30">
                <i class="fa-solid fa-plus text-xs"></i>
                <span><?= htmlspecialchars(__('admin.modules.webhooks.create_webhook'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
    </div>

    <div>
        <?= $tableHtml ?>
    </div>
</div>
