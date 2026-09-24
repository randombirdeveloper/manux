<?php

declare(strict_types=1);

$reorderAjaxUrl = route('admin.categories.reorder_ajax');
$rootOptionLabel = sanitize(__('admin.modules.categories.root_option'));
?>

<div class="admin-page-container" data-sortable-container data-reorder-url="<?= sanitize($reorderAjaxUrl) ?>">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-folder-tree"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.categories.title')) ?></span>
                </h1>
                <p class="admin-page-hero__subtitle"><?= sanitize(__('admin.modules.categories.subtitle')) ?></p>
            </div>
        </div>

        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.categories.add') ?>" class="admin-btn admin-btn--primary">
                <i class="fa-solid fa-plus"></i>
                <span><?= sanitize(__('admin.common.create')) ?></span>
            </a>
        </div>
    </div>

    <div class="admin-tip-box">
        <div class="admin-tip-box__icon">
            <i class="fa-solid fa-lightbulb"></i>
        </div>
        <div class="admin-tip-box__content">
            <span class="admin-tip-box__title"><?= sanitize(__('admin.modules.categories.usage_tip')) ?>:</span>
            <span><?= sanitize(__('admin.modules.categories.usage_help')) ?></span>
        </div>
    </div>

    <div class="category-table-wrapper">
        <?= $tableHtml ?? '' ?>
    </div>
</div>

<template id="categoryTreeOptionsTemplate">
    <option value="0"><?= $rootOptionLabel ?></option>
    <?php if (!empty($categories)): ?>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c->id ?>"><?= sanitize($c->name) ?></option>
        <?php endforeach; ?>
    <?php endif; ?>
</template>
