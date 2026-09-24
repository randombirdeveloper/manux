<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$pluginForm = FormBuilder::create(route('admin.plugins.store'), 'POST')
    ->setSubmitLabel(__('admin.common.upload'))
    ->file('plugin_package', [
        'label' => __('admin.modules.plugins.package_file'),
        'required' => true,
        'icon' => 'fa-file-zipper',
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
                    <span><?= sanitize(__('admin.modules.plugins.install_plugin')) ?></span>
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
