<?php

declare(strict_types=1);

?>

<div class="admin-page-container max-w-4xl">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-pen-to-square"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize($pageTitle) ?></span>
                </h1>
                <p class="admin-page-hero__subtitle">
                    <?= sanitize(__('admin.modules.prefixes.edit_subtitle', ['name' => $prefix->name ?? ''])) ?>
                </p>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.prefixes') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.back')) ?></span>
            </a>
        </div>
    </div>

    <div class="admin-panel">
        <?= $formHtml ?>
    </div>
</div>
