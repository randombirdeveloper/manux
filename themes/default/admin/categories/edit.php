<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()->enqueue('admin_categories_js');

$updateUrl = route('admin.categories.update', ['id' => $category['id']]);
$cancelUrl = route('admin.categories');
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-folder-open"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.categories.edit_category')) ?></span>
                    <span class="badge badge-primary">#<?= (int)$category['id'] ?></span>
                </h1>
                <p class="admin-page-hero__subtitle"><?= sanitize((string)($category['name'] ?? '')) ?></p>
            </div>
        </div>

        <div class="admin-page-hero__actions">
            <a href="<?= $cancelUrl ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.cancel')) ?></span>
            </a>
            <button type="submit" form="categoryEditForm" class="admin-btn admin-btn--primary">
                <i class="fa-solid fa-check"></i>
                <span><?= sanitize(__('admin.common.save')) ?></span>
            </button>
        </div>
    </div>

    <form id="categoryEditForm" action="<?= $updateUrl ?>" method="POST" enctype="multipart/form-data" class="space-y-6">
        <?= function_exists('csrf_field') ? csrf_field() : '' ?>
        <?php \App\Core\FileLoader::include('theme.default.admin_categories_form', get_defined_vars()); ?>
    </form>
</div>
