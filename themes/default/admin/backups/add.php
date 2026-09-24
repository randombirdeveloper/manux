<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$backupForm = FormBuilder::create(route('admin.backups.store'), 'POST')
    ->setSubmitLabel(__('admin.modules.backups.start_backup'))
    ->switch('include_uploads', [
        'label' => __('admin.modules.backups.include_uploads'),
        'checked' => true,
    ]);
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-database"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.backups.create_backup')) ?></span>
                </h1>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.backups') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.cancel')) ?></span>
            </a>
        </div>
    </div>

    <div class="admin-panel">
        <?= $backupForm->render() ?>
    </div>
</div>
