<?php

declare(strict_types=1);
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-clock-rotate-left text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.post_revisions.title'), ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
        </div>
    </div>

    <div>
        <?= $tableHtml ?>
    </div>
</div>
