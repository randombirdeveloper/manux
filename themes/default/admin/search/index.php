<?php

declare(strict_types=1);
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-magnifying-glass text-brand-600"></i>
                <span><?= sanitize(__('admin.modules.search.title')) ?></span>
            </h1>
            <p class="text-sm text-dark-muted mt-1">
                <span><?= sanitize(__('admin.modules.search.reindex_desc')) ?></span>
            </p>
        </div>
        <div>
            <form action="<?= route('admin.search.reindex') ?>" method="POST" class="inline" data-confirm="<?= sanitize(__('admin.modules.search.confirm_reindex')) ?>" <?= confirmation_dataset(route('admin.search.reindex')) ?>>
                <?= csrf_field() ?>
                <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-brand-600 hover:bg-brand-500 text-white transition-all flex items-center gap-2 shadow-lg shadow-brand-600/20">
                    <i class="fa-solid fa-arrows-rotate"></i>
                    <span><?= sanitize(__('admin.modules.search.reindex_all')) ?></span>
                </button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="glass-panel p-6 rounded-2xl border border-dark-border bg-dark-bg/60">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400">
                    <i class="fa-solid fa-circle-check text-xl"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-white m-0"><?= sanitize(__('admin.modules.search.index_status')) ?></h3>
                    <p class="text-xs text-emerald-400 mt-1 uppercase font-semibold tracking-wider"><?= sanitize(__('admin.common.active')) ?></p>
                </div>
            </div>
        </div>

        <div class="glass-panel p-6 rounded-2xl border border-dark-border bg-dark-bg/60">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-brand-500/10 border border-brand-500/20 flex items-center justify-center text-brand-400">
                    <i class="fa-solid fa-database text-xl"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-white m-0"><?= sanitize(__('admin.modules.search.total_indexed')) ?></h3>
                    <p class="text-2xl font-extrabold text-white mt-1"><?= (int)($totalThreads ?? 0) ?></p>
                </div>
            </div>
        </div>
    </div>
</div>
