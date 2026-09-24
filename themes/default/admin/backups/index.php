<?php

declare(strict_types=1);
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-database"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.backups.title')) ?></span>
                </h1>
                <p class="admin-page-hero__subtitle"><?= sanitize(__('admin.modules.backups.subtitle')) ?></p>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.backups.add') ?>" class="admin-btn admin-btn--primary">
                <i class="fa-solid fa-plus"></i>
                <span><?= sanitize(__('admin.modules.backups.create_backup')) ?></span>
            </a>
        </div>
    </div>

    <?php if (!empty($scheduleFormHtml)): ?>
    <div class="admin-panel">
        <div class="admin-panel__header">
            <div class="admin-panel__icon">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
            <div>
                <h2 class="admin-panel__title"><?= sanitize(__('admin.modules.backups.auto_schedule')) ?></h2>
                <?php if (!empty($scheduleSettings['last_run_at'])): ?>
                    <p class="admin-panel__subtitle">
                        <?= sanitize(__('admin.modules.backups.last_auto_backup')) ?>: <?= sanitize((string)$scheduleSettings['last_run_at']) ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>
        <div class="admin-field-group">
            <?= $scheduleFormHtml ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="admin-panel">
        <div class="admin-panel__header">
            <div class="admin-panel__icon">
                <i class="fa-solid fa-box-archive"></i>
            </div>
            <div>
                <h2 class="admin-panel__title"><?= sanitize(__('admin.modules.backups.title')) ?></h2>
            </div>
        </div>
        <?= $tableHtml ?>
    </div>
</div>

