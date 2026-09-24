<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$pluginForm = FormBuilder::create(route('admin.plugins.update', ['id' => urlencode($pluginId)]), 'POST')
    ->setSubmitLabel(__('admin.common.save'))
    ->switch('is_enabled', [
        'label' => __('admin.common.active'),
        'checked' => !empty($isEnabled),
    ]);
?>

<div class="admin-page-container max-w-4xl">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-puzzle-piece"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize($pageTitle) ?></span>
                </h1>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.plugins') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.cancel')) ?></span>
            </a>
        </div>
    </div>

    <div class="admin-panel">
        <?= $pluginForm->render() ?>
    </div>
</div>
