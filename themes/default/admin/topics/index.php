<?php

declare(strict_types=1);
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-comments"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.topics.title')) ?></span>
                </h1>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.topics.add') ?>" class="admin-btn admin-btn--primary">
                <i class="fa-solid fa-plus"></i>
                <span><?= sanitize(__('admin.modules.topics.create_topic')) ?></span>
            </a>
        </div>
    </div>

    <div>
        <?= $tableHtml ?>
    </div>

    <select id="bulkUserSelectSource" class="hidden">
        <option value=""><?= sanitize(__('admin.modules.topics.select_user')) ?></option>
        <?php foreach ($users ?? [] as $u): ?>
            <option value="<?= $u->id ?>"><?= sanitize($u->username) ?> (#<?= $u->id ?>)</option>
        <?php endforeach; ?>
    </select>
</div>
