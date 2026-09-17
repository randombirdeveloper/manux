<?php

declare(strict_types=1);
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-arrows-split-up-and-left text-brand-600"></i>
                <span><?= sanitize(__('admin.modules.outbox.title')) ?></span>
            </h1>
        </div>
        <div class="flex items-center gap-3">
            <form action="<?= route('admin.outbox.purge') ?>" method="POST" class="inline" data-confirm="<?= sanitize(__('admin.modules.outbox.confirm_purge')) ?>" <?= confirmation_dataset(route('admin.outbox.purge')) ?>>
                <?= csrf_field() ?>
                <button type="submit" class="px-4 py-2.5 rounded-full text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all flex items-center gap-2 cursor-pointer border-0">
                    <i class="fa-solid fa-trash-can text-xs"></i>
                    <span><?= sanitize(__('admin.modules.outbox.purge')) ?></span>
                </button>
            </form>
        </div>
    </div>

    <div>
        <?= $tableHtml ?>
    </div>
</div>
