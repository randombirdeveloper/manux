<?php

declare(strict_types=1);

?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-paper-plane text-brand-600"></i>
                <span><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
            <p class="text-xs text-dark-muted mt-1 m-0">
                <?= htmlspecialchars(__('plugins.newsletter.admin_subtitle'), ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>
        <div class="px-4 py-2 rounded-xl bg-brand-600/15 border border-brand-600/30 text-brand-300 font-mono text-xs font-bold flex items-center gap-2">
            <i class="fa-solid fa-users"></i>
            <span><?= (int)$subscriberCount ?> <?= htmlspecialchars(__('plugins.newsletter.active_subscribers'), ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1 space-y-6">
            <div class="bg-dark-surface border border-dark-border rounded-2xl p-6 shadow-xl space-y-4">
                <h3 class="text-sm font-bold text-white m-0 flex items-center gap-2 border-b border-dark-border/60 pb-3">
                    <i class="fa-solid fa-envelope-open-text text-brand-400"></i>
                    <span><?= htmlspecialchars(__('plugins.newsletter.compose_campaign'), ENT_QUOTES, 'UTF-8') ?></span>
                </h3>
                <?= $formHtml ?>
            </div>
        </div>

        <div class="lg:col-span-2 space-y-6">
            <div class="bg-dark-surface border border-dark-border rounded-2xl overflow-hidden shadow-xl">
                <div class="p-4 border-b border-dark-border/60">
                    <h3 class="text-sm font-bold text-white m-0 flex items-center gap-2">
                        <i class="fa-solid fa-clock-rotate-left text-brand-400"></i>
                        <span><?= htmlspecialchars(__('plugins.newsletter.campaign_history'), ENT_QUOTES, 'UTF-8') ?></span>
                    </h3>
                </div>
                <?= $tableHtml ?>
            </div>
        </div>
    </div>
</div>
