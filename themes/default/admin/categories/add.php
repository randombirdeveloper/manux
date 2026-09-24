<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()->enqueue('admin_categories_js');

$storeUrl = route('admin.categories.store');
$cancelUrl = route('admin.categories');
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-folder-plus"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.categories.new_category')) ?></span>
                </h1>
                <p class="admin-page-hero__subtitle"><?= sanitize(__('admin.modules.categories.new_category_subtitle')) ?></p>
            </div>
        </div>

        <div class="admin-page-hero__actions">
            <a href="<?= $cancelUrl ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.cancel')) ?></span>
            </a>
            <button type="submit" form="categoryAddForm" class="admin-btn admin-btn--primary">
                <i class="fa-solid fa-check"></i>
                <span><?= sanitize(__('admin.common.save')) ?></span>
            </button>
        </div>
    </div>

    <form id="categoryAddForm" action="<?= $storeUrl ?>" method="POST" enctype="multipart/form-data" class="space-y-6">
        <?= function_exists('csrf_field') ? csrf_field() : '' ?>
        <?php \App\Core\FileLoader::include('theme.default.admin_categories_form', get_defined_vars()); ?>
    </form>
</div>
