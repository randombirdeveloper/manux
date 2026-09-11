<?php

declare(strict_types=1);

use App\Form\FormBuilder;
?>

<div class="space-y-6 w-full">
    <?php if (!empty($success)): ?>
        <div data-swal-type="success" data-swal-toast="true" data-swal-title="<?= htmlspecialchars(__('admin.common.success')) ?>" data-swal-text="<?= htmlspecialchars($success) ?>" class="hidden"></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div data-swal-type="error" data-swal-title="<?= htmlspecialchars(__('messages.error.title')) ?>" data-swal-text="<?= htmlspecialchars($error) ?>" class="hidden"></div>
    <?php endif; ?>

    <div class="flex items-center gap-3">
        <a href="<?= route('admin.roles') ?>" class="text-dark-muted hover:text-white transition-colors" title="<?= htmlspecialchars(__('admin.common.back'), ENT_QUOTES, 'UTF-8') ?>">
            <i class="fa-solid fa-arrow-left text-lg"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-white m-0 flex items-center gap-2">
                <i class="fa-solid fa-user-plus text-brand-600"></i>
                <span><?= htmlspecialchars($pageTitle) ?></span>
            </h1>
            <p class="text-xs text-dark-muted m-0 mt-1"><?= htmlspecialchars(__('admin.modules.roles.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </div>

    <form action="<?= route('admin.roles.create') ?>" method="POST" class="space-y-6">
        <?= \App\Http\Middlewares\CsrfMiddleware::getField() ?>

        <div class="bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md">
            <?= $formHtml ?>
        </div>

        <?php \App\View\ViewRenderer::include(__DIR__ . '/partials/badge_designer.php', get_defined_vars()); ?>

        <div class="flex justify-end gap-3 pt-2">
            <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs py-3 px-6 rounded-xl transition-all shadow-md shadow-brand-600/30 cursor-pointer border-0">
                <?= htmlspecialchars(__('admin.modules.roles.create_role'), ENT_QUOTES, 'UTF-8') ?>
            </button>
        </div>
    </form>
</div>
