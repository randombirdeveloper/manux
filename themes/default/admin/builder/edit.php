<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$form = FormBuilder::create(route('admin.builder.layouts.save'), 'POST')
    ->setSubmitLabel(__('admin.common.save'))
    ->text('slug', [
        'label' => __('builder.page_slug'),
        'value' => $slug ?? 'home',
        'required' => true,
        'icon' => 'fa-file-code',
    ])
    ->textarea('layout_json', [
        'label' => __('builder.layout_schema_json'),
        'value' => $layoutJson ?? "{\n  \"components\": []\n}",
        'required' => true,
        'rows' => 8,
    ]);
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-shapes"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('builder.title')) ?> - <?= sanitize(__('admin.common.edit')) ?></span>
                </h1>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.builder') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.back')) ?></span>
            </a>
        </div>
    </div>

    <div class="admin-panel">
        <?= $form->render() ?>
    </div>
</div>
