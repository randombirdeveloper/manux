<?php

declare(strict_types=1);

?>

<div class="space-y-6 max-w-4xl mx-auto">
    <div>
        <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
            <i class="fa-solid fa-eye-slash text-amber-500"></i>
            <span><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></span>
        </h1>
        <p class="text-xs text-dark-muted mt-1 m-0">
            <?= htmlspecialchars(__('plugins.reputation_conceal.admin_subtitle'), ENT_QUOTES, 'UTF-8') ?>
        </p>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-2xl p-6 shadow-xl space-y-6">
        <h3 class="text-sm font-bold text-amber-400 m-0 flex items-center gap-2 border-b border-dark-border/60 pb-3">
            <i class="fa-solid fa-sliders"></i>
            <span><?= htmlspecialchars(__('plugins.reputation_conceal.rules_title'), ENT_QUOTES, 'UTF-8') ?></span>
        </h3>

        <?= $formHtml ?>
    </div>
</div>
