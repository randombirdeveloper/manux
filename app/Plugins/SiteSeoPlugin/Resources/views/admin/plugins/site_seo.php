<?php

declare(strict_types=1);

$saveUrl = route('admin.plugins.site_seo.update');
$backUrl = route('admin.plugins');
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-earth-americas text-brand-600"></i>
                <span><?= htmlspecialchars(__('plugins.site_seo.admin_title'), ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
            <p class="text-xs text-dark-muted m-0 mt-1"><?= htmlspecialchars(__('plugins.site_seo.admin_subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div>
            <a href="<?= $backUrl ?>" class="px-4 py-2 rounded-xl text-xs font-bold bg-dark-surface border border-dark-border text-dark-muted hover:text-white transition-all flex items-center gap-2 no-underline">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= htmlspecialchars(__('admin.common.back'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md">
        <form action="<?= $saveUrl ?>" method="POST" class="space-y-5">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold text-dark-muted uppercase tracking-wider mb-2">
                        <?= htmlspecialchars(__('plugins.site_seo.meta_title'), ENT_QUOTES, 'UTF-8') ?>
                    </label>
                    <input type="text" name="meta_title" value="<?= htmlspecialchars((string)($settings['meta_title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars(__('plugins.site_seo.meta_title_placeholder'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-dark-bg border border-dark-border text-white text-sm rounded-xl px-4 py-3 focus:outline-none focus:border-brand-500 transition-colors">
                </div>

                <div>
                    <label class="block text-xs font-bold text-dark-muted uppercase tracking-wider mb-2">
                        <?= htmlspecialchars(__('plugins.site_seo.canonical_url'), ENT_QUOTES, 'UTF-8') ?>
                    </label>
                    <input type="url" name="canonical_url" value="<?= htmlspecialchars((string)($settings['canonical_url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars(__('plugins.site_seo.canonical_url_placeholder'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-dark-bg border border-dark-border text-white text-sm rounded-xl px-4 py-3 focus:outline-none focus:border-brand-500 transition-colors font-mono">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-dark-muted uppercase tracking-wider mb-2">
                    <?= htmlspecialchars(__('plugins.site_seo.meta_description'), ENT_QUOTES, 'UTF-8') ?>
                </label>
                <textarea name="meta_description" rows="2" placeholder="<?= htmlspecialchars(__('plugins.site_seo.meta_description_placeholder'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-dark-bg border border-dark-border text-white text-sm rounded-xl px-4 py-3 focus:outline-none focus:border-brand-500 transition-colors"><?= htmlspecialchars((string)($settings['meta_description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-dark-muted uppercase tracking-wider mb-2">
                    <?= htmlspecialchars(__('plugins.site_seo.meta_keywords'), ENT_QUOTES, 'UTF-8') ?>
                </label>
                <input type="text" name="meta_keywords" value="<?= htmlspecialchars((string)($settings['meta_keywords'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars(__('plugins.site_seo.meta_keywords_placeholder'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-dark-bg border border-dark-border text-white text-sm rounded-xl px-4 py-3 focus:outline-none focus:border-brand-500 transition-colors">
            </div>

            <div class="pt-4 border-t border-dark-border/60">
                <h3 class="text-sm font-bold text-white m-0 mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-share-nodes text-brand-500"></i>
                    <span><?= htmlspecialchars(__('plugins.site_seo.og_section'), ENT_QUOTES, 'UTF-8') ?></span>
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-bold text-dark-muted uppercase tracking-wider mb-2">
                            <?= htmlspecialchars(__('plugins.site_seo.og_title'), ENT_QUOTES, 'UTF-8') ?>
                        </label>
                        <input type="text" name="og_title" value="<?= htmlspecialchars((string)($settings['og_title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars(__('plugins.site_seo.og_title_placeholder'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-dark-bg border border-dark-border text-white text-sm rounded-xl px-4 py-3 focus:outline-none focus:border-brand-500 transition-colors">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-dark-muted uppercase tracking-wider mb-2">
                            <?= htmlspecialchars(__('plugins.site_seo.og_image'), ENT_QUOTES, 'UTF-8') ?>
                        </label>
                        <input type="url" name="og_image" value="<?= htmlspecialchars((string)($settings['og_image'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars(__('plugins.site_seo.og_image_placeholder'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-dark-bg border border-dark-border text-white text-sm rounded-xl px-4 py-3 focus:outline-none focus:border-brand-500 transition-colors font-mono">
                    </div>
                </div>

                <div class="mt-4">
                    <label class="block text-xs font-bold text-dark-muted uppercase tracking-wider mb-2">
                        <?= htmlspecialchars(__('plugins.site_seo.og_description'), ENT_QUOTES, 'UTF-8') ?>
                    </label>
                    <textarea name="og_description" rows="2" placeholder="<?= htmlspecialchars(__('plugins.site_seo.og_description_placeholder'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-dark-bg border border-dark-border text-white text-sm rounded-xl px-4 py-3 focus:outline-none focus:border-brand-500 transition-colors"><?= htmlspecialchars((string)($settings['og_description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
            </div>

            <div class="pt-4 border-t border-dark-border/60">
                <label class="block text-xs font-bold text-dark-muted uppercase tracking-wider mb-2">
                    <?= htmlspecialchars(__('plugins.site_seo.structured_data'), ENT_QUOTES, 'UTF-8') ?>
                </label>
                <textarea name="structured_data" rows="4" placeholder="<?= htmlspecialchars(__('plugins.site_seo.structured_data_placeholder'), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-dark-bg border border-dark-border text-white text-xs rounded-xl px-4 py-3 focus:outline-none focus:border-brand-500 transition-colors font-mono"><?= htmlspecialchars((string)($settings['structured_data'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <div class="pt-4 border-t border-dark-border/60 flex items-center gap-3">
                <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs px-6 py-3 rounded-xl transition-all cursor-pointer border-0 shadow-md shadow-brand-600/30 flex items-center gap-2">
                    <i class="fa-solid fa-check"></i>
                    <span><?= htmlspecialchars(__('admin.common.save'), ENT_QUOTES, 'UTF-8') ?></span>
                </button>
                <a href="<?= $backUrl ?>" class="px-5 py-3 rounded-xl text-xs font-semibold bg-dark-bg hover:bg-dark-surface border border-dark-border text-dark-muted hover:text-white transition-all no-underline">
                    <?= htmlspecialchars(__('admin.common.cancel'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            </div>
        </form>
    </div>
</div>
