<?php
use App\Form\FormBuilder;
?>
<link rel="stylesheet" href="/assets/css/admin-roles.css">

<div class="space-y-6 max-w-3xl">
    <?php if (!empty($success)): ?>
        <div data-swal-type="success" data-swal-toast="true" data-swal-title="<?= htmlspecialchars(__('admin.common.success') ?? 'Başarılı') ?>" data-swal-text="<?= htmlspecialchars($success) ?>" class="hidden"></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div data-swal-type="error" data-swal-title="<?= htmlspecialchars(__('messages.error') ?? 'Hata') ?>" data-swal-text="<?= htmlspecialchars($error) ?>" class="hidden"></div>
    <?php endif; ?>

    <div class="flex items-center gap-3">
        <a href="<?= route('admin.roles') ?>" class="text-dark-muted hover:text-white transition-colors" title="<?= __('admin.common.back') ?>">
            <i class="fa-solid fa-arrow-left text-lg"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-white m-0 flex items-center gap-2">
                <i class="fa-solid fa-user-plus text-brand-600"></i>
                <span><?= htmlspecialchars($pageTitle) ?></span>
            </h1>
            <p class="text-xs text-dark-muted m-0 mt-1"><?= __('admin.modules.roles.subtitle') ?></p>
        </div>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md">
        <?= $formHtml ?>
    </div>
</div>
