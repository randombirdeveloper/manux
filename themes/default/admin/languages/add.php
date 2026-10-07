<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$langForm = FormBuilder::create(route('admin.languages.store'), 'POST')
    ->setSubmitLabel(__('admin.common.save'))
    ->text('code', [
        'label' => __('admin.modules.languages.code'),
        'placeholder' => __('admin.modules.languages.code_placeholder'),
        'required' => true,
        'icon' => 'fa-language',
    ])
    ->text('name', [
        'label' => __('admin.modules.languages.name'),
        'placeholder' => __('admin.modules.languages.name_placeholder'),
        'required' => true,
        'icon' => 'fa-font',
    ])
    ->text('country', [
        'label' => __('admin.common.flag'),
        'placeholder' => __('admin.modules.languages.flag_placeholder'),
        'required' => true,
        'icon' => 'fa-flag',
    ]);
?>

<div class="admin-page-container max-w-4xl">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-language"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.languages.add_language')) ?></span>
                </h1>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.languages') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.cancel')) ?></span>
            </a>
        </div>
    </div>

    <div class="admin-panel">
        <?= $langForm->render() ?>
    </div>
</div>
