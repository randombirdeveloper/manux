<?php

declare(strict_types=1);

$template = $template ?? null;
?>
<div class="admin-card mb-6 max-w-3xl">
    <div class="admin-card-header flex justify-between items-center">
        <h2 class="text-xl font-bold"><?= sanitize($template ? $template->getTitle() : '') ?></h2>
        <a href="<?= sanitize(route('admin.media.templates')) ?>" class="admin-btn admin-btn-secondary admin-btn-sm">
            &larr; <?= sanitize(__('media.common.cancel')) ?>
        </a>
    </div>
    <div class="p-6 space-y-6">
        <div>
            <div class="text-sm text-gray-400"><?= sanitize(__('media.common.notes')) ?></div>
            <p class="mt-1"><?= sanitize($template ? (string)$template->getDescription() : '') ?: '-' ?></p>
        </div>

        <div>
            <div class="text-sm text-gray-400 mb-2"><?= sanitize(__('media.tier_editor.title')) ?></div>
            <div class="flex gap-2 flex-wrap">
                <?php foreach ($template?->getDefaultTiers() ?? [] as $tier): ?>
                    <span class="px-3 py-1 rounded font-bold text-gray-900" data-dynamic-bg="<?= sanitize((string)($tier['color'] ?? '#ff7f7f')) ?>" data-tier-color="<?= sanitize((string)($tier['color'] ?? '#ff7f7f')) ?>">
                        <?= sanitize((string)($tier['label'] ?? '')) ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>

        <hr class="border-gray-700" />

        <div class="flex gap-4">
            <form method="POST" action="<?= sanitize(route('admin.media.templates.review', ['id' => (int)$template?->getId()])) ?>">
                <input type="hidden" name="action" value="approve" />
                <button type="submit" class="admin-btn admin-btn-primary">
                    <i class="fa-solid fa-check"></i> <?= sanitize(__('media.admin.approve')) ?>
                </button>
            </form>

            <form method="POST" action="<?= sanitize(route('admin.media.templates.review', ['id' => (int)$template?->getId()])) ?>" class="flex-1 flex gap-2">
                <input type="hidden" name="action" value="reject" />
                <input type="text" name="rejection_reason" class="admin-input flex-1" placeholder="<?= sanitize(__('media.admin.rejection_reason_prompt')) ?>" required />
                <button type="submit" class="admin-btn admin-btn-danger">
                    <i class="fa-solid fa-xmark"></i> <?= sanitize(__('media.admin.reject')) ?>
                </button>
            </form>
        </div>
    </div>
</div>
