<?php

declare(strict_types=1);

?>
<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-photo-film"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.media.title')) ?></span>
                </h1>
                <p class="admin-page-hero__subtitle"><?= sanitize(__('admin.modules.media.storage_stats')) ?></p>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <form method="POST" action="<?= sanitize(route('admin.media.clean')) ?>">
                <input type="hidden" name="_token" value="<?= sanitize(\App\Http\Middlewares\CsrfMiddleware::getToken()) ?>">
                <button type="submit" class="admin-btn admin-btn--secondary">
                    <i class="fa-solid fa-broom text-brand-600"></i>
                    <span><?= sanitize(__('admin.modules.media.clean_orphans')) ?></span>
                </button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="stat-card">
            <div class="stat-card__body">
                <p class="stat-card__title"><?= sanitize(__('admin.modules.media.total_files')) ?></p>
                <p class="stat-card__value"><?= number_format((int)($totalFiles ?? 0)) ?></p>
            </div>
            <div class="stat-card__icon-box">
                <i class="fa-solid fa-file"></i>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-card__body">
                <p class="stat-card__title"><?= sanitize(__('admin.modules.media.total_size')) ?></p>
                <p class="stat-card__value text-brand-600"><?= sanitize((string)($totalSize ?? '0 B')) ?></p>
            </div>
            <div class="stat-card__icon-box">
                <i class="fa-solid fa-hard-drive"></i>
            </div>
        </div>
    </div>

    <div>
        <?= $tableHtml ?? '' ?>
    </div>
</div>
