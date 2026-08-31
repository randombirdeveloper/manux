<?php

declare(strict_types=1);
?>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-users text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.members.title'), ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
        </div>
        <a href="<?= route('admin.members.add') ?>" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-4 py-2 rounded-full flex items-center gap-2 transition-all">
            <i class="fa-solid fa-user-plus"></i>
            <span><?= htmlspecialchars(__('admin.modules.members.create_member'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
    </div>

    <div>
        <?= $tableHtml ?>
    </div>
</div>
