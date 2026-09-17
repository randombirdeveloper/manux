<?php

declare(strict_types=1);

$malClientId = $malClientId ?? '';
$providersStatus = $providersStatus ?? [];
\App\View\Theme\StyleLoader::getInstance()->enqueue('media_library_js');
?>
<div class="admin-card mb-6" data-media-config data-test-provider-url="<?= sanitize(route('api.v1.admin.media.providers.test')) ?>">
    <div class="admin-card-header">
        <h2 class="text-xl font-bold"><?= sanitize(__('media.admin.providers_title')) ?></h2>
    </div>
    <div class="p-6">
        <form method="POST" action="<?= sanitize(route('admin.media.providers')) ?>" class="space-y-4 max-w-xl">
            <div>
                <label class="block text-sm font-medium mb-1">
                    <?= sanitize(__('media.provider.mal')) ?> <?= sanitize(__('media.admin.client_id')) ?>
                </label>
                <input type="text" name="media_mal_client_id" value="<?= sanitize($malClientId) ?>" class="admin-input w-full" placeholder="<?= sanitize(__('media.admin.enter_client_id')) ?>" />
                <p class="text-xs text-gray-400 mt-1"><?= sanitize(__('media.admin.mal_desc')) ?></p>
            </div>
            <div>
                <button type="submit" class="admin-btn admin-btn-primary">
                    <?= sanitize(__('media.common.save')) ?>
                </button>
            </div>
        </form>

        <hr class="my-6 border-gray-700" />

        <h3 class="text-lg font-semibold mb-4"><?= sanitize(__('media.common.status')) ?></h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach ($providersStatus as $ps): ?>
                <div class="p-4 rounded border border-gray-700 bg-gray-800 flex justify-between items-center">
                    <div>
                        <div class="font-bold text-base"><?= sanitize($ps['name']) ?></div>
                        <div class="text-xs text-gray-400"><?= sanitize($ps['provider']->value) ?></div>
                    </div>
                    <div class="flex items-center gap-2">
                        <?php if ($ps['is_available']): ?>
                            <span class="px-2 py-1 bg-green-900 text-green-300 text-xs rounded-full font-semibold">
                                <?= sanitize(__('media.admin.is_active')) ?>
                            </span>
                            <button type="button" data-action="test-connection" data-provider="<?= sanitize($ps['provider']->value) ?>" class="text-xs text-blue-400 hover:underline">
                                <?= sanitize(__('media.admin.test_connection')) ?>
                            </button>
                        <?php else: ?>
                            <span class="px-2 py-1 bg-red-900 text-red-300 text-xs rounded-full font-semibold">
                                <?= sanitize(__('media.admin.inactive')) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

