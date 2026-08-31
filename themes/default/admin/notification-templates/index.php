<?php

declare(strict_types=1);
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-envelope-open-text text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.notification_templates.title'), ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
        </div>
        <div class="flex items-center gap-3">
            <a href="<?= route('admin.notification_templates.add') ?>" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-5 py-2.5 rounded-full flex items-center gap-2 transition-all cursor-pointer no-underline shadow-md shadow-brand-600/30">
                <i class="fa-solid fa-plus text-xs"></i>
                <span><?= htmlspecialchars(__('admin.modules.notification_templates.create_template'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
    </div>

    <div>
        <?= $tableHtml ?>
    </div>
</div>
