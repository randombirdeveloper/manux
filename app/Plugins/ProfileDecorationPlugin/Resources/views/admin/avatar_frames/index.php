<?php

declare(strict_types=1);

?>

<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
            <i class="fa-solid fa-wand-magic-sparkles text-purple-400"></i>
            <span><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></span>
        </h1>
        <p class="text-xs text-dark-muted mt-1 m-0">
            <?= htmlspecialchars(__('plugins.profile_decoration.admin_subtitle'), ENT_QUOTES, 'UTF-8') ?>
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-dark-surface border border-dark-border rounded-2xl overflow-hidden shadow-xl">
                <div class="p-4 border-b border-dark-border/60">
                    <h3 class="text-sm font-bold text-white m-0 flex items-center gap-2">
                        <i class="fa-solid fa-circle-user text-purple-400"></i>
                        <span><?= htmlspecialchars(__('plugins.profile_decoration.available_frames'), ENT_QUOTES, 'UTF-8') ?></span>
                    </h3>
                </div>
                <?= $tableHtml ?>
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-dark-surface border border-dark-border rounded-2xl p-6 shadow-xl">
                <h3 class="text-sm font-bold text-white m-0 mb-4 flex items-center gap-2 border-b border-dark-border/60 pb-3">
                    <i class="fa-solid fa-plus-circle text-emerald-400"></i>
                    <span><?= htmlspecialchars(__('plugins.profile_decoration.add_frame'), ENT_QUOTES, 'UTF-8') ?></span>
                </h3>
                <?= $formHtml ?>
            </div>
        </div>
    </div>
</div>
