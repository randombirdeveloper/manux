<?php

declare(strict_types=1);
?>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-comments text-brand-600"></i>
                <span><?= sanitize(__('admin.modules.topics.title')) ?></span>
            </h1>
        </div>
        <a href="<?= route('admin.topics.add') ?>" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-4 py-2 rounded-full flex items-center gap-2 transition-all">
            <i class="fa-solid fa-plus"></i>
            <span><?= sanitize(__('admin.modules.topics.create_topic')) ?></span>
        </a>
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
