<?php

declare(strict_types=1);
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-magnifying-glass"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.search.title')) ?></span>
                </h1>
                <p class="admin-page-hero__subtitle">
                    <span><?= sanitize(__('admin.modules.search.reindex_desc')) ?></span>
                </p>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <form action="<?= route('admin.search.reindex') ?>" method="POST" class="inline" data-confirm="<?= sanitize(__('admin.modules.search.confirm_reindex')) ?>" <?= confirmation_dataset(route('admin.search.reindex')) ?>>
                <?= csrf_field() ?>
                <button type="submit" class="admin-btn admin-btn--primary">
                    <i class="fa-solid fa-arrows-rotate"></i>
                    <span><?= sanitize(__('admin.modules.search.reindex_all')) ?></span>
                </button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="admin-panel">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400">
                    <i class="fa-solid fa-circle-check text-xl"></i>
                </div>
                <div>
                    <h3 class="admin-panel__title"><?= sanitize(__('admin.modules.search.index_status')) ?></h3>
                    <p class="text-xs text-emerald-400 mt-1 uppercase font-semibold tracking-wider"><?= sanitize(__('admin.common.active')) ?></p>
                </div>
            </div>
        </div>

        <div class="admin-panel">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-brand-500/10 border border-brand-500/20 flex items-center justify-center text-brand-400">
                    <i class="fa-solid fa-database text-xl"></i>
                </div>
                <div>
                    <h3 class="admin-panel__title"><?= sanitize(__('admin.modules.search.total_indexed')) ?></h3>
                    <p class="text-2xl font-extrabold text-white mt-1"><?= (int)($totalThreads ?? 0) ?></p>
                </div>
            </div>
        </div>
    </div>
</div>
