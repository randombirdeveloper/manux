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
                <i class="fa-solid fa-user-shield"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.roles.title')) ?></span>
                </h1>
                <p class="admin-page-hero__subtitle"><?= sanitize(__('admin.modules.roles.subtitle')) ?></p>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.roles.create') ?>" class="admin-btn admin-btn--primary">
                <i class="fa-solid fa-plus"></i>
                <span><?= sanitize(__('admin.modules.roles.create_role')) ?></span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="stat-card">
            <div class="stat-card__body">
                <p class="stat-card__title"><?= sanitize(__('admin.modules.roles.title')) ?></p>
                <p class="stat-card__value"><?= (int)($rolesCount ?? 0) ?></p>
            </div>
            <div class="stat-card__icon-box">
                <i class="fa-solid fa-user-shield"></i>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-card__body">
                <p class="stat-card__title"><?= sanitize(__('admin.modules.roles.custom_role')) ?></p>
                <p class="stat-card__value"><?= (int)($customRolesCount ?? 0) ?></p>
            </div>
            <div class="stat-card__icon-box">
                <i class="fa-solid fa-layer-group"></i>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-card__body">
                <p class="stat-card__title"><?= sanitize(__('admin.common.default')) ?></p>
                <p class="stat-card__value"><?= (int)($rolesCount ?? 0) - (int)($customRolesCount ?? 0) ?></p>
            </div>
            <div class="stat-card__icon-box">
                <i class="fa-solid fa-lock"></i>
            </div>
        </div>
    </div>

    <div>
        <?php if (isset($rolesTable) && $rolesTable instanceof \App\Table\TableBuilder): ?>
            <?= $rolesTable->render() ?>
        <?php endif; ?>
    </div>
</div>
