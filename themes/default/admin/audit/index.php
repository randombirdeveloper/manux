<?php

declare(strict_types=1);
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
            <i class="fa-solid fa-clipboard-list text-brand-600"></i>
            <span><?= sanitize(__('admin.modules.audit.title')) ?></span>
        </h1>
    </div>

    <div>
        <?= $tableHtml ?>
    </div>
</div>
