<?php

declare(strict_types=1);
use App\Form\FormBuilder;
?>
<link rel="stylesheet" href="/assets/css/admin-roles.css?v=<?= time() ?>">
<script src="/assets/js/admin-roles.js?v=<?= time() ?>" defer></script>

<div class="space-y-6">
    <?php if (!empty($success)): ?>
        <div data-swal-type="success" data-swal-toast="true" data-swal-title="<?= htmlspecialchars(__('admin.common.success')) ?>" data-swal-text="<?= htmlspecialchars($success) ?>" class="hidden"></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div data-swal-type="error" data-swal-title="<?= htmlspecialchars(__('messages.error.title')) ?>" data-swal-text="<?= htmlspecialchars($error) ?>" class="hidden"></div>
    <?php endif; ?>

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-user-shield text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.roles.title'), ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
            <p class="text-xs text-dark-muted m-0 mt-1"><?= htmlspecialchars(__('admin.modules.roles.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div>
            <a href="<?= route('admin.roles.create') ?>" class="bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-lg shadow-brand-600/30 transition-all flex items-center gap-2 no-underline">
                <i class="fa-solid fa-plus text-sm"></i>
                <span><?= htmlspecialchars(__('admin.modules.roles.create_role'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="p-4 rounded-xl bg-dark-surface border border-dark-border flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-brand-600/15 border border-brand-600/30 flex items-center justify-center text-brand-500 text-xl font-bold">
                <i class="fa-solid fa-user-shield"></i>
            </div>
            <div>
                <span class="block text-2xl font-extrabold text-white leading-tight"><?= (int)($rolesCount ?? 0) ?></span>
                <span class="text-xs text-dark-muted font-medium"><?= htmlspecialchars(__('admin.modules.roles.title'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>
        <div class="p-4 rounded-xl bg-dark-surface border border-dark-border flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-500/15 border border-emerald-500/30 flex items-center justify-center text-emerald-400 text-xl font-bold">
                <i class="fa-solid fa-layer-group"></i>
            </div>
            <div>
                <span class="block text-2xl font-extrabold text-white leading-tight"><?= (int)($customRolesCount ?? 0) ?></span>
                <span class="text-xs text-dark-muted font-medium"><?= htmlspecialchars(__('admin.modules.roles.custom_role'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>
        <div class="p-4 rounded-xl bg-dark-surface border border-dark-border flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-indigo-500/15 border border-indigo-500/30 flex items-center justify-center text-indigo-400 text-xl font-bold">
                <i class="fa-solid fa-lock"></i>
            </div>
            <div>
                <span class="block text-2xl font-extrabold text-white leading-tight"><?= (int)($rolesCount ?? 0) - (int)($customRolesCount ?? 0) ?></span>
                <span class="text-xs text-dark-muted font-medium"><?= htmlspecialchars(__('admin.common.default'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>
    </div>

    <div class="space-y-4">
        <?php if (isset($rolesTable) && $rolesTable instanceof \App\Table\TableBuilder): ?>
            <?= $rolesTable->render() ?>
        <?php endif; ?>
    </div>
</div>
