<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$themeForm = FormBuilder::create(route('admin.themes.store'), 'POST')
    ->setSubmitLabel(__('admin.common.upload'))
    ->file('theme_package', [
        'label' => __('admin.modules.themes.package_file'),
        'required' => true,
        'icon' => 'fa-file-zipper',
    ]);
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-palette"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.themes.install_theme')) ?></span>
                </h1>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.themes') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.cancel')) ?></span>
            </a>
        </div>
    </div>

    <div class="admin-panel">
        <?= $themeForm->render() ?>
    </div>
</div>
