<?php

declare(strict_types=1);

$endpointUrl = $marketplaceEndpointUrl ?? 'https://marketplace.manux.org';
$isConnected = $marketplaceIsConnected ?? true;
$lastSynced = $marketplaceLastSynced ?? date('Y-m-d H:i:s');
?>

<div class="admin-panel p-6 max-w-3xl">
    <div class="flex items-center justify-between pb-5 border-b border-dark-border/60 mb-6">
        <div>
            <h2 class="text-base font-bold text-white"><?= sanitize(__('admin.modules.plugins.marketplace_connection')) ?></h2>
            <p class="text-xs text-dark-muted mt-0.5"><?= sanitize(__('admin.modules.plugins.tab_connection')) ?></p>
        </div>
        <div>
            <?php if ($isConnected): ?>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 flex items-center gap-1.5">
                    <i class="fa-solid fa-circle-check"></i>
                    <span><?= sanitize(__('admin.modules.plugins.status_connected')) ?></span>
                </span>
            <?php else: ?>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-500/15 text-rose-400 border border-rose-500/30 flex items-center gap-1.5">
                    <i class="fa-solid fa-circle-xmark"></i>
                    <span><?= sanitize(__('admin.modules.plugins.status_offline')) ?></span>
                </span>
            <?php endif; ?>
        </div>
    </div>

    <form method="POST" action="<?= route('admin.plugins.test_connection') ?>" class="space-y-4">
        <?= csrf_field() ?>
        <div>
            <label class="block text-xs font-semibold text-white mb-2"><?= sanitize(__('admin.modules.plugins.endpoint_url')) ?></label>
            <input type="text"
                   name="endpoint_url"
                   value="<?= sanitize($endpointUrl) ?>"
                   class="w-full bg-dark-bg border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-brand-500 font-mono transition-colors">
        </div>

        <div>
            <label class="block text-xs font-semibold text-white mb-2"><?= sanitize(__('admin.modules.plugins.api_token')) ?></label>
            <input type="password"
                   name="api_token"
                   placeholder="••••••••••••••••"
                   class="w-full bg-dark-bg border border-dark-border rounded-lg px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-brand-500 font-mono transition-colors">
        </div>

        <div class="text-xs text-dark-muted pt-2 flex items-center gap-2">
            <i class="fa-solid fa-clock-rotate-left"></i>
            <span><?= sanitize(__('admin.modules.plugins.last_synced')) ?>: <?= sanitize($lastSynced) ?></span>
        </div>

        <div class="pt-4 border-t border-dark-border/60 flex items-center gap-3">
            <button type="submit" class="admin-btn admin-btn--primary">
                <i class="fa-solid fa-bolt"></i>
                <span><?= sanitize(__('admin.modules.plugins.test_connection')) ?></span>
            </button>
        </div>
    </form>
</div>
