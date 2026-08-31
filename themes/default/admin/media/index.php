<?php

declare(strict_types=1);

?>
<div class="space-y-6">
    <div class="flex items-center justify-between pb-4 border-b border-dark-border">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight"><?= htmlspecialchars(__('admin.modules.media.title')) ?></h1>
            <p class="text-xs text-dark-muted mt-1"><?= htmlspecialchars(__('admin.modules.media.storage_stats')) ?></p>
        </div>
        <div class="flex items-center gap-3">
            <form method="POST" action="<?= htmlspecialchars(route('admin.media.clean')) ?>">
                <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Http\Middlewares\CsrfMiddleware::getToken()) ?>">
                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-dark-surface border border-dark-border text-dark-muted hover:text-white hover:border-brand-500/40 transition-all cursor-pointer flex items-center gap-2">
                    <i class="fa-solid fa-broom text-brand-400"></i>
                    <?= htmlspecialchars(__('admin.modules.media.clean_orphans')) ?>
                </button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-dark-surface border border-dark-border rounded-2xl p-5 shadow-sm space-y-1">
            <div class="text-xs text-dark-muted"><?= htmlspecialchars(__('admin.modules.media.total_files')) ?></div>
            <div class="text-2xl font-extrabold text-white"><?= number_format((int)($totalFiles ?? 0)) ?></div>
        </div>
        <div class="bg-dark-surface border border-dark-border rounded-2xl p-5 shadow-sm space-y-1">
            <div class="text-xs text-dark-muted"><?= htmlspecialchars(__('admin.modules.media.total_size')) ?></div>
            <div class="text-2xl font-extrabold text-brand-400"><?= htmlspecialchars((string)($totalSize ?? '0 B')) ?></div>
        </div>
    </div>

    <div class="space-y-4">
        <?= $tableHtml ?? '' ?>
    </div>
</div>
