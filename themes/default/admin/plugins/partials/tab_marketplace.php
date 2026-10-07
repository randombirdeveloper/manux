<?php

declare(strict_types=1);

$searchQuery = $marketplaceSearchQuery ?? '';
$selectedCategory = $marketplaceCategory ?? '';
$categories = [
    'all' => __('admin.modules.plugins.all_categories'),
    'moderation' => __('admin.modules.plugins.cat_moderation'),
    'security' => __('admin.modules.plugins.cat_security'),
    'gamification' => __('admin.modules.plugins.cat_gamification'),
    'ui' => __('admin.modules.plugins.cat_ui'),
    'media' => __('admin.modules.plugins.cat_media'),
    'integrations' => __('admin.modules.plugins.cat_integrations'),
    'utilities' => __('admin.modules.plugins.cat_utilities'),
];
$extensions = $marketplaceExtensions ?? [];
?>

<div class="space-y-6">
    <div class="admin-panel p-4 flex flex-col md:flex-row items-center justify-between gap-4">
        <form method="GET" action="<?= route('admin.plugins') ?>" class="w-full flex flex-col md:flex-row items-center gap-3">
            <input type="hidden" name="tab" value="marketplace">
            <div class="relative flex-1 w-full">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-sm"></i>
                <input type="text"
                       name="q"
                       value="<?= sanitize($searchQuery) ?>"
                       placeholder="<?= sanitize(__('admin.modules.plugins.search_marketplace')) ?>"
                       class="w-full bg-dark-bg border border-dark-border rounded-lg pl-10 pr-4 py-2 text-sm text-white focus:outline-none focus:border-brand-500 transition-colors">
            </div>
            <div class="w-full md:w-48">
                <select name="category" class="w-full bg-dark-bg border border-dark-border rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-brand-500 transition-colors">
                    <?php foreach ($categories as $catKey => $catLabel): ?>
                        <option value="<?= sanitize($catKey === 'all' ? '' : $catKey) ?>" <?= ($selectedCategory === $catKey || ($selectedCategory === '' && $catKey === 'all')) ? 'selected' : '' ?>>
                            <?= sanitize($catLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="admin-btn admin-btn--primary px-4 py-2 text-sm whitespace-nowrap">
                <i class="fa-solid fa-filter"></i>
                <span><?= sanitize(__('admin.modules.plugins.filter_category')) ?></span>
            </button>
        </form>
    </div>

    <?php if (empty($extensions)): ?>
        <div class="admin-panel p-12 text-center text-dark-muted">
            <i class="fa-solid fa-store text-4xl mb-3 text-dark-border"></i>
            <p class="text-base font-medium"><?= sanitize(__('admin.common.no_records_found')) ?></p>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($extensions as $ext): ?>
                <?php
                $slug = (string)($ext['slug'] ?? '');
                $name = (string)($ext['name'] ?? $slug);
                $version = (string)($ext['latest_version'] ?? '1.0.0');
                $pubName = (string)($ext['publisher_name'] ?? 'Official');
                $isVerified = !empty($ext['is_verified']);
                $desc = (string)($ext['description'] ?? '');
                $downloads = (int)($ext['downloads_count'] ?? 0);
                $isInstalled = in_array($slug, (array)($installedPluginSlugs ?? []), true);
                ?>
                <div class="admin-panel p-5 flex flex-col justify-between hover:border-dark-border/80 transition-all">
                    <div>
                        <div class="flex items-start justify-between gap-3 mb-3">
                            <div class="flex items-center gap-2.5">
                                <div class="w-10 h-10 rounded-xl bg-brand-600/15 text-brand-400 flex items-center justify-center text-lg">
                                    <i class="fa-solid fa-cube"></i>
                                </div>
                                <div>
                                    <h3 class="font-bold text-white text-base leading-tight"><?= sanitize($name) ?></h3>
                                    <div class="flex items-center gap-1.5 text-xs text-dark-muted mt-0.5">
                                        <span><?= sanitize($pubName) ?></span>
                                        <?php if ($isVerified): ?>
                                            <i class="fa-solid fa-circle-check text-emerald-400 text-[11px]" title="<?= sanitize(__('admin.modules.plugins.trust_verified')) ?>"></i>
                                        <?php endif; ?>
                                        <span class="text-dark-border">•</span>
                                        <span class="font-mono text-[11px]"><?= sanitize('v' . $version) ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <p class="text-xs text-dark-muted line-clamp-3 mb-4 leading-relaxed">
                            <?= sanitize($desc) ?>
                        </p>
                    </div>

                    <div class="pt-4 border-t border-dark-border/60 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5 text-xs text-dark-muted">
                            <i class="fa-solid fa-download text-[11px]"></i>
                            <span><?= number_format($downloads) ?></span>
                        </div>

                        <?php if ($isInstalled): ?>
                            <span class="px-3 py-1 rounded-lg text-xs font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/20">
                                <i class="fa-solid fa-check mr-1"></i>
                                <?= sanitize(__('admin.common.active')) ?>
                            </span>
                        <?php else: ?>
                            <?php $installUrl = route('admin.plugins.marketplace_install'); ?>
                            <form action="<?= $installUrl ?>" method="POST" class="inline"
                                  data-confirm="<?= sanitize(__('admin.modules.plugins.install_now') . ': ' . $name) ?>"
                                  <?= confirmation_dataset($installUrl, 'POST') ?>>
                                <?= csrf_field() ?>
                                <input type="hidden" name="slug" value="<?= sanitize($slug) ?>">
                                <input type="hidden" name="version" value="<?= sanitize($version) ?>">
                                <button type="submit" class="admin-btn admin-btn--primary px-3 py-1.5 text-xs font-semibold">
                                    <i class="fa-solid fa-cloud-arrow-down"></i>
                                    <span><?= sanitize(__('admin.modules.plugins.install_now')) ?></span>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
