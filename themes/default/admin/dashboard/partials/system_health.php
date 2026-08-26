<!-- Left: Donut Circle Chart & System Metrics Card -->
<div class="bg-dark-surface border border-dark-border rounded-xl p-6 flex flex-col justify-between shadow-md">
    <div>
        <h3 class="text-base font-bold text-white m-0"><?= __('admin.dashboard.current_balance') ?></h3>
        <p class="text-xs text-dark-muted m-0 mt-1"><?= __('admin.dashboard.balance_subtitle') ?></p>

        <!-- Glowing Donut Arc -->
        <div class="py-6 flex flex-col items-center justify-center relative">
            <div class="w-40 h-40 rounded-full border-8 border-dark-border border-t-brand-600 border-r-brand-600 flex flex-col items-center justify-center shadow-lg shadow-brand-600/20">
                <span class="text-2xl font-bold text-white">100%</span>
                <span class="text-[10px] text-dark-muted"><?= __('admin.dashboard.status_operational') ?></span>
            </div>
        </div>
    </div>

    <!-- Transfer / Queue Drivers List -->
    <div class="space-y-3 pt-4 border-t border-dark-border">
        <div class="flex items-center justify-between p-3 bg-dark-bg/60 rounded-lg">
            <div>
                <p class="text-xs font-semibold text-white m-0"><?= __('admin.dashboard.transfer_stripe') ?></p>
                <p class="text-[10px] text-dark-muted m-0">SQLite / In-Memory</p>
            </div>
            <span class="text-xs font-bold text-emerald-400"><?= __('admin.common.active') ?></span>
        </div>
        <div class="flex items-center justify-between p-3 bg-dark-bg/60 rounded-lg">
            <div>
                <p class="text-xs font-semibold text-white m-0"><?= __('admin.dashboard.transfer_paypal') ?></p>
                <p class="text-[10px] text-dark-muted m-0">Sync / File Queue</p>
            </div>
            <span class="text-xs font-bold text-emerald-400"><?= __('admin.common.active') ?></span>
        </div>
    </div>
</div>
