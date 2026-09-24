<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$tagForm = FormBuilder::create(route('admin.tags.store'), 'POST')
    ->setSubmitLabel(__('admin.common.save'))
    ->text('name', [
        'label' => __('admin.modules.tags.name'),
        'required' => true,
        'icon' => 'fa-tag',
    ])
    ->color('color', [
        'label' => __('admin.modules.tags.color'),
        'value' => '#3b82f6',
    ])
    ->toggle('is_active', [
        'label' => __('admin.common.active'),
        'checked' => true,
    ]);
?>

<div class="admin-page-container max-w-4xl">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-tag"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.tags.create_tag')) ?></span>
                </h1>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.tags') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.cancel')) ?></span>
            </a>
        </div>
    </div>

    <div class="admin-panel">
        <?= $tagForm->render() ?>
    </div>
</div>
