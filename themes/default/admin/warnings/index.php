<?php

declare(strict_types=1);

?>

<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
            <i class="fa-solid fa-triangle-exclamation text-amber-500"></i>
            <span><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></span>
        </h1>
        <p class="text-xs text-dark-muted mt-1 m-0">
            <?= htmlspecialchars(__('admin.modules.warnings.subtitle'), ENT_QUOTES, 'UTF-8') ?>
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-dark-surface border border-dark-border rounded-2xl overflow-hidden shadow-xl">
                <div class="p-4 border-b border-dark-border/60">
                    <h3 class="text-sm font-bold text-white m-0 flex items-center gap-2">
                        <i class="fa-solid fa-list-check text-brand-400"></i>
                        <span><?= htmlspecialchars(__('admin.modules.warnings.predefined_reasons'), ENT_QUOTES, 'UTF-8') ?></span>
                    </h3>
                </div>
                <?= $reasonsTableHtml ?>
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-dark-surface border border-dark-border rounded-2xl p-6 shadow-xl">
                <h3 class="text-sm font-bold text-white m-0 mb-4 flex items-center gap-2 border-b border-dark-border/60 pb-3">
                    <i class="fa-solid fa-plus-circle text-emerald-400"></i>
                    <span><?= htmlspecialchars(__('admin.modules.warnings.add_reason'), ENT_QUOTES, 'UTF-8') ?></span>
                </h3>
                <?= $addReasonFormHtml ?>
            </div>
        </div>
    </div>
</div>
