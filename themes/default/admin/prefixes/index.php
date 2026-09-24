<?php

declare(strict_types=1);

?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-tags"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize($pageTitle) ?></span>
                </h1>
                <p class="admin-page-hero__subtitle">
                    <?= sanitize(__('admin.modules.prefixes.subtitle')) ?>
                </p>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= $createUrl ?>" class="admin-btn admin-btn--primary">
                <i class="fa-solid fa-plus"></i>
                <span><?= sanitize(__('admin.modules.prefixes.create_prefix')) ?></span>
            </a>
        </div>
    </div>

    <div>
        <?= $tableHtml ?>
    </div>
</div>
