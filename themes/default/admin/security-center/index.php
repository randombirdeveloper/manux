<?php

declare(strict_types=1);

?>
<div class="space-y-6">
    <div class="flex items-center justify-between pb-4 border-b border-dark-border">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight"><?= htmlspecialchars(__('admin.modules.security_center.title')) ?></h1>
            <p class="text-xs text-dark-muted mt-1"><?= htmlspecialchars(__('admin.modules.security_center.firewall_rules')) ?></p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1 bg-dark-surface border border-dark-border rounded-2xl p-5 shadow-sm space-y-4">
            <h3 class="font-bold text-white text-sm flex items-center gap-2 pb-3 border-b border-dark-border">
                <i class="fa-solid fa-ban text-red-400"></i>
                <?= htmlspecialchars(__('admin.modules.security_center.ban_ip')) ?>
            </h3>
            <form method="POST" action="<?= htmlspecialchars(route('admin.security.ban')) ?>" class="space-y-4">
                <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Http\Middlewares\CsrfMiddleware::getToken()) ?>">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted mb-1.5"><?= htmlspecialchars(__('admin.modules.security_center.ip_address')) ?></label>
                    <input type="text" name="ip_address" required placeholder="<?= htmlspecialchars(__('admin.modules.security_center.ip_address')) ?>" class="w-full bg-dark-bg border border-dark-border rounded-xl px-3.5 py-2.5 text-sm text-white placeholder:text-dark-muted focus:border-brand-500 outline-none transition-all">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted mb-1.5"><?= htmlspecialchars(__('admin.modules.security_center.reason')) ?></label>
                    <input type="text" name="reason" placeholder="<?= htmlspecialchars(__('admin.modules.security_center.reason')) ?>" class="w-full bg-dark-bg border border-dark-border rounded-xl px-3.5 py-2.5 text-sm text-white placeholder:text-dark-muted focus:border-brand-500 outline-none transition-all">
                </div>
                <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white font-bold text-xs py-3 rounded-xl transition-all shadow-md shadow-red-600/20 cursor-pointer border-0 flex items-center justify-center gap-2">
                    <i class="fa-solid fa-shield-halved"></i>
                    <?= htmlspecialchars(__('admin.modules.security_center.ban_ip')) ?>
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-dark-surface border border-dark-border rounded-2xl p-5 shadow-sm space-y-4">
            <h3 class="font-bold text-white text-sm flex items-center gap-2 pb-3 border-b border-dark-border">
                <i class="fa-solid fa-list-check text-brand-400"></i>
                <?= htmlspecialchars(__('admin.modules.security_center.security_checklist')) ?>
            </h3>
            <div class="space-y-3">
                <?php foreach ((array)($checklist ?? []) as $item): ?>
                    <div class="bg-dark-bg/60 border border-dark-border/50 rounded-xl p-3.5 flex items-center justify-between gap-4">
                        <div class="space-y-0.5">
                            <div class="text-sm font-semibold text-white"><?= htmlspecialchars((string)($item['title'] ?? '')) ?></div>
                            <div class="text-xs text-dark-muted"><?= htmlspecialchars((string)($item['desc'] ?? '')) ?></div>
                        </div>
                        <?php if (!empty($item['passed'])): ?>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                <i class="fa-solid fa-check text-[10px]"></i>
                                <?= htmlspecialchars(__('admin.modules.security_center.status_passed')) ?>
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                                <i class="fa-solid fa-triangle-exclamation text-[10px]"></i>
                                <?= htmlspecialchars(__('admin.modules.security_center.status_warning')) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="space-y-4">
        <?= $tableHtml ?? '' ?>
    </div>
</div>
