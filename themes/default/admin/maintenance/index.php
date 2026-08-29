<?php

declare(strict_types=1);

?>
<div class="space-y-6">
    <div class="flex items-center justify-between pb-4 border-b border-dark-border">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight"><?= htmlspecialchars(__('admin.modules.maintenance.title')) ?></h1>
            <p class="text-xs text-dark-muted mt-1"><?= htmlspecialchars(__('admin.modules.maintenance.cache_flush_title')) ?></p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-dark-surface border border-dark-border rounded-2xl p-5 shadow-sm space-y-4">
            <h3 class="font-bold text-white text-sm flex items-center gap-2 pb-3 border-b border-dark-border">
                <i class="fa-solid fa-broom text-brand-400"></i>
                <?= htmlspecialchars(__('admin.modules.maintenance.cache_flush_title')) ?>
            </h3>
            <div class="space-y-3">
                <form method="POST" action="<?= htmlspecialchars(route('admin.maintenance.cache')) ?>">
                    <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Http\Middlewares\CsrfMiddleware::getToken()) ?>">
                    <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs py-3 rounded-xl transition-all shadow-md shadow-brand-600/20 cursor-pointer border-0 flex items-center justify-center gap-2">
                        <i class="fa-solid fa-rotate"></i>
                        <?= htmlspecialchars(__('admin.modules.maintenance.clear_all')) ?>
                    </button>
                </form>
            </div>
        </div>

        <div class="bg-dark-surface border border-dark-border rounded-2xl p-5 shadow-sm space-y-4">
            <h3 class="font-bold text-white text-sm flex items-center gap-2 pb-3 border-b border-dark-border">
                <i class="fa-solid fa-wrench text-amber-400"></i>
                <?= htmlspecialchars(__('admin.modules.maintenance.db_tools')) ?>
            </h3>
            <div class="space-y-3">
                <form method="POST" action="<?= htmlspecialchars(route('admin.maintenance.optimize')) ?>">
                    <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Http\Middlewares\CsrfMiddleware::getToken()) ?>">
                    <button type="submit" class="w-full bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs py-3 rounded-xl transition-all shadow-md shadow-amber-600/20 cursor-pointer border-0 flex items-center justify-center gap-2">
                        <i class="fa-solid fa-database"></i>
                        <?= htmlspecialchars(__('admin.modules.maintenance.vacuum_db')) ?>
                    </button>
                </form>
            </div>
        </div>

        <div class="bg-dark-surface border border-dark-border rounded-2xl p-5 shadow-sm space-y-4">
            <h3 class="font-bold text-white text-sm flex items-center gap-2 pb-3 border-b border-dark-border">
                <i class="fa-solid fa-scissors text-purple-400"></i>
                <?= htmlspecialchars(__('admin.modules.maintenance.data_pruning')) ?>
            </h3>
            <div class="space-y-2">
                <form method="POST" action="<?= htmlspecialchars(route('admin.maintenance.prune')) ?>">
                    <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Http\Middlewares\CsrfMiddleware::getToken()) ?>">
                    <input type="hidden" name="type" value="audit_logs">
                    <button type="submit" class="w-full bg-dark-bg border border-dark-border hover:border-purple-500/40 text-dark-muted hover:text-white font-semibold text-xs py-2 rounded-xl transition-all cursor-pointer flex items-center justify-center gap-2">
                        <i class="fa-solid fa-trash-can text-purple-400"></i>
                        <?= htmlspecialchars(__('admin.modules.maintenance.prune_audit_logs')) ?>
                    </button>
                </form>
                <form method="POST" action="<?= htmlspecialchars(route('admin.maintenance.prune')) ?>">
                    <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Http\Middlewares\CsrfMiddleware::getToken()) ?>">
                    <input type="hidden" name="type" value="failed_jobs">
                    <button type="submit" class="w-full bg-dark-bg border border-dark-border hover:border-purple-500/40 text-dark-muted hover:text-white font-semibold text-xs py-2 rounded-xl transition-all cursor-pointer flex items-center justify-center gap-2">
                        <i class="fa-solid fa-list-check text-purple-400"></i>
                        <?= htmlspecialchars(__('admin.modules.maintenance.prune_failed_jobs')) ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-2xl p-6 shadow-sm space-y-5">
        <h3 class="font-bold text-white text-base flex items-center gap-2 pb-3 border-b border-dark-border">
            <i class="fa-solid fa-power-off text-red-400"></i>
            <?= htmlspecialchars(__('admin.modules.maintenance.maintenance_mode')) ?>
        </h3>
        <form method="POST" action="<?= htmlspecialchars(route('admin.maintenance.toggle')) ?>" class="space-y-4">
            <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Http\Middlewares\CsrfMiddleware::getToken()) ?>">
            <div class="flex items-center gap-3">
                <input type="checkbox" id="maintenance_mode" name="maintenance_mode" value="1" <?= !empty($maintenanceActive) ? 'checked' : '' ?> class="table-checkbox w-5 h-5 rounded cursor-pointer">
                <label for="maintenance_mode" class="text-sm font-bold text-white cursor-pointer select-none">
                    <?= htmlspecialchars(__('admin.modules.maintenance.maintenance_enable')) ?>
                </label>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted mb-1.5"><?= htmlspecialchars(__('admin.modules.maintenance.maintenance_message')) ?></label>
                <textarea name="maintenance_message" rows="3" placeholder="<?= htmlspecialchars(__('admin.modules.maintenance.maintenance_message_placeholder')) ?>" class="w-full bg-dark-bg border border-dark-border rounded-xl px-3.5 py-2.5 text-sm text-white placeholder:text-dark-muted focus:border-brand-500 outline-none transition-all"><?= htmlspecialchars((string)($maintenanceMessage ?? '')) ?></textarea>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted mb-1.5"><?= htmlspecialchars(__('admin.modules.maintenance.allowed_ips')) ?></label>
                <input type="text" name="maintenance_allowed_ips" value="<?= htmlspecialchars((string)($allowedIps ?? '')) ?>" placeholder="<?= htmlspecialchars(__('admin.modules.maintenance.allowed_ips_placeholder')) ?>" class="w-full bg-dark-bg border border-dark-border rounded-xl px-3.5 py-2.5 text-sm text-white placeholder:text-dark-muted focus:border-brand-500 outline-none transition-all">
            </div>
            <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs px-5 py-3 rounded-xl transition-all shadow-md shadow-brand-600/20 cursor-pointer border-0 flex items-center gap-2">
                <i class="fa-solid fa-floppy-disk"></i>
                <?= htmlspecialchars(__('admin.common.save')) ?>
            </button>
        </form>
    </div>
</div>
