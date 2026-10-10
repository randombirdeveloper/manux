<?php

declare(strict_types=1);
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-arrows-split-up-and-left"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.outbox.title')) ?></span>
                </h1>
            </div>
        </div>
        <div class="admin-page-hero__actions flex items-center gap-2">
            <a href="<?= route('admin.outbox.dead_letter') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-triangle-exclamation text-rose-400"></i>
                <span><?= sanitize(__('admin.modules.outbox.dead_letter_title')) ?></span>
            </a>
            <form action="<?= route('admin.outbox.purge') ?>" method="POST" class="inline" data-confirm="<?= sanitize(__('admin.modules.outbox.confirm_purge')) ?>" <?= confirmation_dataset(route('admin.outbox.purge')) ?>>
                <?= csrf_field() ?>
                <button type="submit" class="admin-btn admin-btn--secondary">
                    <i class="fa-solid fa-trash-can text-rose-400"></i>
                    <span><?= sanitize(__('admin.modules.outbox.purge')) ?></span>
                </button>
            </form>
        </div>
    </div>

    <div>
        <?= $tableHtml ?>
    </div>
</div>
