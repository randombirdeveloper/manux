<?php

declare(strict_types=1);

$updateUrl = route('admin.categories.update', ['id' => $category->id]);
$cancelUrl = route('admin.categories');
?>

<div class="space-y-7 max-w-5xl mx-auto pb-10">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-dark-surface border border-dark-border/60 rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-brand-600 flex items-center justify-center text-white text-xl shadow-lg shadow-brand-600/30 shrink-0">
                <i class="fa-solid fa-pen-to-square"></i>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-dark-text tracking-tight m-0 flex items-center gap-2">
                    <span><?= htmlspecialchars(__('admin.modules.categories.edit_category'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="text-brand-500 font-bold text-base">(<?= htmlspecialchars($category->name, ENT_QUOTES, 'UTF-8') ?>)</span>
                </h1>
                <p class="text-xs text-dark-muted m-0 mt-1"><?= htmlspecialchars(__('admin.modules.categories.edit_category_subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <a href="<?= $cancelUrl ?>" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-dark-bg hover:bg-dark-hover text-dark-muted hover:text-dark-text border border-dark-border/60 transition-all flex items-center gap-2 no-underline">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= htmlspecialchars(__('admin.common.cancel'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
            <button type="submit" form="categoryEditForm" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-brand-600 hover:bg-brand-700 text-white transition-all shadow-lg shadow-brand-600/30 flex items-center gap-2 cursor-pointer border-0">
                <i class="fa-solid fa-check"></i>
                <span><?= htmlspecialchars(__('admin.common.save'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
        </div>
    </div>

    <form id="categoryEditForm" action="<?= $updateUrl ?>" method="POST" enctype="multipart/form-data" class="space-y-6">
        <?= function_exists('csrf_field') ? csrf_field() : '' ?>
        <?php \App\View\ViewRenderer::include(__DIR__ . '/partials/form.php', get_defined_vars()); ?>
    </form>
</div>
<script src="<?= htmlspecialchars(asset('js/admin-categories.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
