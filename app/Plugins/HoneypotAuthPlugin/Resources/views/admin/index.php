<?php

declare(strict_types=1);
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-shield-virus text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.honeypot.title'), ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
        </div>
        <div class="flex items-center gap-3">
            <form action="<?= route('admin.honeypot.clear') ?>" method="POST" class="inline" data-confirm="<?= htmlspecialchars(__('admin.modules.honeypot.confirm_clear'), ENT_QUOTES, 'UTF-8') ?>" <?= confirmation_dataset(route('admin.honeypot.clear')) ?>>
                <?= csrf_field() ?>
                <button type="submit" class="px-4 py-2.5 rounded-full text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all flex items-center gap-2 cursor-pointer border-0">
                    <i class="fa-solid fa-trash-can text-xs"></i>
                    <span><?= htmlspecialchars(__('admin.modules.honeypot.clear_logs'), ENT_QUOTES, 'UTF-8') ?></span>
                </button>
            </form>
        </div>
    </div>

    <div>
        <?= $tableHtml ?>
    </div>
</div>
