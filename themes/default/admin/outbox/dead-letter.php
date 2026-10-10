<?php

declare(strict_types=1);
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon bg-rose-500/10 text-rose-400">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.outbox.dead_letter_title')) ?></span>
                </h1>
                <p class="text-xs text-dark-muted mt-1">
                    <span><?= sanitize(__('admin.modules.outbox.dead_letter_description')) ?></span>
                </p>
            </div>
        </div>
        <div class="admin-page-hero__actions flex items-center gap-2">
            <a href="<?= route('admin.outbox') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.back')) ?></span>
            </a>
            <?php if (($totalDeadLetter ?? 0) > 0): ?>
            <form action="<?= route('admin.outbox.dead_letter.retry_all') ?>" method="POST" class="inline" data-confirm="<?= sanitize(__('admin.modules.outbox.confirm_retry_all')) ?>" <?= confirmation_dataset(route('admin.outbox.dead_letter.retry_all')) ?>>
                <?= csrf_field() ?>
                <button type="submit" class="admin-btn admin-btn--primary bg-brand-600 hover:bg-brand-500 text-white">
                    <i class="fa-solid fa-rotate-right"></i>
                    <span><?= sanitize(__('admin.modules.outbox.retry_all')) ?></span>
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <div>
        <?= $tableHtml ?>
    </div>
</div>
