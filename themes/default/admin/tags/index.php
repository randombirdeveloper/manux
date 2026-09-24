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
                    <span><?= sanitize(__('admin.modules.tags.title')) ?></span>
                </h1>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.tags.add') ?>" class="admin-btn admin-btn--primary">
                <i class="fa-solid fa-plus"></i>
                <span><?= sanitize(__('admin.modules.tags.create_tag')) ?></span>
            </a>
        </div>
    </div>

    <div>
        <?= $tableHtml ?>
    </div>
</div>
