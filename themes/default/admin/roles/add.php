<?php

declare(strict_types=1);

use App\Form\FormBuilder;

?>

<div class="admin-page-container">
    <?php if (!empty($success)): ?>
        <div data-swal-type="success" data-swal-toast="true" data-swal-title="<?= sanitize(__('admin.common.success')) ?>" data-swal-text="<?= sanitize($success) ?>" class="hidden"></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div data-swal-type="error" data-swal-title="<?= sanitize(__('messages.error.title')) ?>" data-swal-text="<?= sanitize($error) ?>" class="hidden"></div>
    <?php endif; ?>

    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-user-plus"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize($pageTitle) ?></span>
                </h1>
                <p class="admin-page-hero__subtitle"><?= sanitize(__('admin.modules.roles.subtitle')) ?></p>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.roles') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.back')) ?></span>
            </a>
        </div>
    </div>

    <form action="<?= route('admin.roles.create') ?>" method="POST" class="space-y-6">
        <?= \App\Http\Middlewares\CsrfMiddleware::getField() ?>

        <div class="admin-panel">
            <?= $formHtml ?>
        </div>

        <?php \App\Core\FileLoader::include('theme.default.admin_badge_designer', get_defined_vars()); ?>

        <div class="flex justify-end gap-3 pt-2">
            <button type="submit" class="admin-btn admin-btn--primary">
                <i class="fa-solid fa-check mr-1.5"></i>
                <span><?= sanitize(__('admin.modules.roles.create_role')) ?></span>
            </button>
        </div>
    </form>
</div>
