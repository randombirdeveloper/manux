<?php

declare(strict_types=1);

?>
<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-gauge"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.dashboard.title')) ?></span>
                </h1>
                <p class="admin-page-hero__subtitle"><?= sanitize(__('admin.dashboard.subtitle')) ?></p>
            </div>
        </div>

        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.topics') ?>" class="admin-btn admin-btn--primary">
                <i class="fa-solid fa-plus"></i>
                <span><?= sanitize(__('admin.dashboard.create_new')) ?></span>
            </a>
        </div>
    </div>

    <?php \App\Core\FileLoader::include('theme.default.admin_stat_cards', get_defined_vars()); ?>

    <div class="admin-dashboard-grid">
        <?php \App\Core\FileLoader::include('theme.default.admin_system_health', get_defined_vars()); ?>
        <?php \App\Core\FileLoader::include('theme.default.admin_recent_threads', get_defined_vars()); ?>
    </div>

    <?php \App\Core\FileLoader::include('theme.default.admin_recent_members', get_defined_vars()); ?>
</div>
