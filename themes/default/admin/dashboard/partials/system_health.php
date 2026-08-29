<?php

declare(strict_types=1);

?>

<div class="bg-dark-surface border border-dark-border rounded-xl p-6 flex flex-col justify-between shadow-md">
    <div>
        <h3 class="text-base font-bold text-white m-0"><?= htmlspecialchars(__('admin.dashboard.current_balance'), ENT_QUOTES, 'UTF-8') ?></h3>
        <p class="text-xs text-dark-muted m-0 mt-1"><?= htmlspecialchars(__('admin.dashboard.balance_subtitle'), ENT_QUOTES, 'UTF-8') ?></p>

        
        <div class="py-6 flex flex-col items-center justify-center relative">
            <div class="w-40 h-40 rounded-full border-8 border-dark-border border-t-brand-600 border-r-brand-600 flex flex-col items-center justify-center shadow-lg shadow-brand-600/20">
                <span class="text-2xl font-bold text-white">100%</span>
                <span class="text-[10px] text-dark-muted"><?= htmlspecialchars(__('admin.dashboard.status_operational'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>
    </div>

    
    <div class="space-y-3 pt-4 border-t border-dark-border">
        <div class="flex items-center justify-between p-3 bg-dark-bg/60 rounded-lg">
            <div>
                <p class="text-xs font-semibold text-white m-0"><?= htmlspecialchars(__('admin.dashboard.transfer_stripe'), ENT_QUOTES, 'UTF-8') ?></p>
                <p class="text-[10px] text-dark-muted m-0"><?= htmlspecialchars(__('admin.dashboard.database_adapter'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <span class="text-xs font-bold text-emerald-400"><?= htmlspecialchars(__('admin.common.active'), ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <div class="flex items-center justify-between p-3 bg-dark-bg/60 rounded-lg">
            <div>
                <p class="text-xs font-semibold text-white m-0"><?= htmlspecialchars(__('admin.dashboard.transfer_paypal'), ENT_QUOTES, 'UTF-8') ?></p>
                <p class="text-[10px] text-dark-muted m-0"><?= htmlspecialchars(__('admin.dashboard.queue_adapter'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <span class="text-xs font-bold text-emerald-400"><?= htmlspecialchars(__('admin.common.active'), ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    </div>
</div>
