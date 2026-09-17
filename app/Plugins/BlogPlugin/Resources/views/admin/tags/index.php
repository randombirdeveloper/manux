<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()->enqueue('blog_css')->enqueue('blog_admin_tags_js');

$tags = $tags ?? [];
?>
<div class="admin-content-shell">
    <div class="admin-page-header">
        <div class="admin-page-header__title">
            <h1><i class="fa-solid fa-tags text-indigo-400 mr-2"></i> <?= sanitize(__('blog.admin.tags')) ?></h1>
            <span class="badge badge--neutral"><?= count($tags) ?></span>
        </div>
    </div>

    <div class="admin-grid-2col">
        <div class="admin-card">
            <div class="admin-card__header">
                <h2 class="admin-card__title"><?= sanitize(__('blog.admin.tags')) ?></h2>
            </div>
            <div class="p-4">
                <?php if (empty($tags)): ?>
                    <p class="text-sm text-muted-foreground"><?= sanitize(__('blog.common.no_records')) ?></p>
                <?php else: ?>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($tags as $tag): ?>
                            <div class="inline-flex items-center gap-2 p-2 rounded-lg border border-white/10 bg-white/5">
                                <span class="blog-tag blog-tag--<?= sanitize($tag->getStyle()->value) ?>" style="--tag-color: <?= sanitize($tag->getColor()) ?>;">
                                    #<?= sanitize($tag->getName()) ?>
                                </span>
                                <span class="text-xs text-muted-foreground font-mono">(<?= $tag->getPostCount() ?>)</span>
                                <form action="<?= sanitize(route('admin.blog.tags.delete')) ?>" method="POST" style="display:inline;">
                                    <input type="hidden" name="_method" value="DELETE" />
                                    <input type="hidden" name="id" value="<?= $tag->getId() ?>" />
                                    <button type="submit" class="text-xs text-red-400 hover:text-red-300 p-1" data-confirm="<?= sanitize(__('blog.admin.confirm_delete')) ?>">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card__header">
                <h2 class="admin-card__title"><?= sanitize(__('blog.admin.save')) ?> <?= sanitize(__('blog.admin.tags')) ?></h2>
            </div>
            <form action="<?= sanitize(route('admin.blog.tags.save')) ?>" method="POST" class="p-4 space-y-4" data-tag-form="true">
                <div>
                    <label for="tag_name" class="admin-form-label"><?= sanitize(__('blog.admin.tag_name')) ?> *</label>
                    <input type="text" name="name" id="tag_name" required class="admin-form-input" data-tag-input="name" />
                </div>

                <div>
                    <label for="tag_style" class="admin-form-label"><?= sanitize(__('blog.admin.tag_style')) ?></label>
                    <select name="style" id="tag_style" class="admin-form-select" data-tag-input="style">
                        <option value="light"><?= sanitize(__('blog.admin.tag_style_light')) ?></option>
                        <option value="dark"><?= sanitize(__('blog.admin.tag_style_dark')) ?></option>
                        <option value="badge"><?= sanitize(__('blog.admin.tag_style_badge')) ?></option>
                    </select>
                </div>

                <div>
                    <label for="tag_color" class="admin-form-label"><?= sanitize(__('blog.admin.category_color')) ?></label>
                    <input type="color" name="color" id="tag_color" value="#64748b" class="admin-form-color" data-tag-input="color" />
                </div>

                <div class="p-4 rounded-xl border border-white/10 bg-black/20">
                    <div class="text-xs font-bold text-muted-foreground mb-3"><?= sanitize(__('blog.admin.live_preview')) ?>:</div>
                    <div class="flex items-center gap-4">
                        <div class="p-3 bg-white text-black rounded-lg">
                            <span class="text-xs text-gray-500 block mb-1"><?= sanitize(__('blog.admin.light_theme')) ?>:</span>
                            <span class="blog-tag blog-tag--light" id="tag-preview-light" style="--tag-color: #64748b;"><?= '#' . sanitize(__('blog.admin.sample_tag')) ?></span>
                        </div>
                        <div class="p-3 bg-gray-900 text-white rounded-lg">
                            <span class="text-xs text-gray-400 block mb-1"><?= sanitize(__('blog.admin.dark_theme')) ?>:</span>
                            <span class="blog-tag blog-tag--light" id="tag-preview-dark" style="--tag-color: #64748b;"><?= '#' . sanitize(__('blog.admin.sample_tag')) ?></span>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn--primary w-full justify-center">
                    <i class="fa-solid fa-save mr-2"></i> <?= sanitize(__('blog.admin.save')) ?>
                </button>
            </form>
        </div>
    </div>
</div>
