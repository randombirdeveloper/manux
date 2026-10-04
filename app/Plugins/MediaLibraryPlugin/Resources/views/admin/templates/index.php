<?php

declare(strict_types=1);

$pendingTemplates = $pendingTemplates ?? [];
?>
<div class="admin-card mb-6">
    <div class="admin-card-header flex justify-between items-center">
        <h2 class="text-xl font-bold"><?= sanitize(__('media.admin.templates_review_title')) ?></h2>
    </div>
    <div class="p-6">
        <?php if (empty($pendingTemplates)): ?>
            <p class="text-gray-400"><?= sanitize(__('media.common.no_records')) ?></p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-700 text-gray-400 text-sm">
                            <th scope="col" class="py-2"><?= sanitize(__('media.common.title')) ?></th>
                            <th scope="col" class="py-2"><?= sanitize(__('media.common.type')) ?></th>
                            <th scope="col" class="py-2"><?= sanitize(__('media.common.status')) ?></th>
                            <th scope="col" class="py-2"><?= sanitize(__('media.common.actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingTemplates as $t): ?>
                            <tr class="border-b border-gray-800 hover:bg-gray-800">
                                <td class="py-3 font-semibold"><?= sanitize($t->getTitle()) ?></td>
                                <td class="py-3"><?= sanitize($t->getCategory()) ?></td>
                                <td class="py-3">
                                    <span class="px-2 py-1 bg-yellow-900 text-yellow-300 text-xs rounded-full">
                                        <?= sanitize($t->getStatus()->label()) ?>
                                    </span>
                                </td>
                                <td class="py-3">
                                    <a href="/admin/media/templates/<?= $t->getId() ?>/review" class="admin-btn admin-btn-sm admin-btn-primary">
                                        <?= sanitize(__('media.common.details')) ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
