<?php

declare(strict_types=1);

$settings = $settings ?? [];
?>
<div class="admin-content-shell">
    <div class="admin-page-header">
        <div class="admin-page-header__title">
            <h1><i class="fa-solid fa-sliders text-indigo-400 mr-2"></i> <?= sanitize(__('blog.admin.settings')) ?></h1>
        </div>
    </div>

    <div class="admin-card max-w-3xl">
        <form action="<?= sanitize(route('admin.blog.settings.save')) ?>" method="POST" class="p-6 space-y-6">
            <div class="space-y-4">
                <h2 class="text-sm font-bold uppercase tracking-wider text-indigo-400 border-b border-white/10 pb-2">
                    <i class="fa-solid fa-images mr-2"></i> <?= sanitize(__('blog.slider.heading')) ?>
                </h2>

                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="slider_enabled" value="1" <?= !empty($settings['slider_enabled']) ? 'checked' : '' ?> class="admin-form-checkbox" />
                    <span class="text-sm font-medium"><?= sanitize(__('blog.settings.slider_enabled')) ?></span>
                </label>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
                    <div>
                        <label for="slider_limit" class="admin-form-label"><?= sanitize(__('blog.settings.slider_limit')) ?></label>
                        <input type="number" name="slider_limit" id="slider_limit" value="<?= (int)($settings['slider_limit'] ?? 5) ?>" min="1" max="10" class="admin-form-input" />
                    </div>

                    <div>
                        <label for="slider_period" class="admin-form-label"><?= sanitize(__('blog.settings.slider_period') ?: __('blog.page_builder.prop_period')) ?></label>
                        <select name="slider_period" id="slider_period" class="admin-form-input">
                            <option value="7d" <?= ($settings['slider_period'] ?? '30d') === '7d' ? 'selected' : '' ?>><?= sanitize(__('blog.page_builder.period_7d') ?: '7 Gün') ?></option>
                            <option value="30d" <?= ($settings['slider_period'] ?? '30d') === '30d' ? 'selected' : '' ?>><?= sanitize(__('blog.page_builder.period_30d') ?: '30 Gün') ?></option>
                            <option value="all" <?= ($settings['slider_period'] ?? '30d') === 'all' ? 'selected' : '' ?>><?= sanitize(__('blog.page_builder.period_all') ?: 'Tüm Zamanlar') ?></option>
                        </select>
                    </div>

                    <div class="flex items-center pt-6">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" name="slider_autoplay" value="1" <?= !empty($settings['slider_autoplay']) ? 'checked' : '' ?> class="admin-form-checkbox" />
                            <span class="text-sm"><?= sanitize(__('blog.settings.slider_autoplay')) ?></span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="space-y-4 pt-4">
                <h2 class="text-sm font-bold uppercase tracking-wider text-indigo-400 border-b border-white/10 pb-2">
                    <i class="fa-solid fa-book-open mr-2"></i> <?= sanitize(__('blog.admin.posts')) ?>
                </h2>

                <div>
                    <label for="posts_per_page" class="admin-form-label"><?= sanitize(__('blog.settings.posts_per_page')) ?></label>
                    <input type="number" name="posts_per_page" id="posts_per_page" value="<?= (int)($settings['posts_per_page'] ?? 10) ?>" min="1" max="50" class="admin-form-input" />
                </div>

                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="require_review" value="1" <?= !empty($settings['require_review']) ? 'checked' : '' ?> class="admin-form-checkbox" />
                    <span class="text-sm font-medium"><?= sanitize(__('blog.settings.require_review')) ?></span>
                </label>
            </div>

            <div class="space-y-4 pt-4">
                <h2 class="text-sm font-bold uppercase tracking-wider text-indigo-400 border-b border-white/10 pb-2">
                    <i class="fa-solid fa-comments mr-2"></i> <?= sanitize(__('blog.comments.title')) ?>
                </h2>

                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="comments_enabled" value="1" <?= !empty($settings['comments_enabled']) ? 'checked' : '' ?> class="admin-form-checkbox" />
                    <span class="text-sm font-medium"><?= sanitize(__('blog.settings.comments_enabled')) ?></span>
                </label>

                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="guest_comments" value="1" <?= !empty($settings['guest_comments']) ? 'checked' : '' ?> class="admin-form-checkbox" />
                    <span class="text-sm"><?= sanitize(__('blog.settings.guest_comments')) ?></span>
                </label>

                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="auto_approve_comments" value="1" <?= !empty($settings['auto_approve_comments']) ? 'checked' : '' ?> class="admin-form-checkbox" />
                    <span class="text-sm"><?= sanitize(__('blog.settings.auto_approve_comments')) ?></span>
                </label>
            </div>

            <div class="pt-4 border-t border-white/10">
                <button type="submit" class="btn btn--primary">
                    <i class="fa-solid fa-save mr-2"></i> <?= sanitize(__('blog.admin.save')) ?>
                </button>
            </div>
        </form>
    </div>
</div>
