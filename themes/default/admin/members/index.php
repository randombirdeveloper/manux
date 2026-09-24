<?php

declare(strict_types=1);
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-users"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.members.title')) ?></span>
                </h1>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.members.add') ?>" class="admin-btn admin-btn--primary">
                <i class="fa-solid fa-user-plus"></i>
                <span><?= sanitize(__('admin.modules.members.create_member')) ?></span>
            </a>
        </div>
    </div>

    <div>
        <?= $tableHtml ?>
    </div>
</div>
