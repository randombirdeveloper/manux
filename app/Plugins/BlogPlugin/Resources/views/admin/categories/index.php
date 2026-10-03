<?php

declare(strict_types=1);

$tree = $tree ?? [];
$categories = $categories ?? [];
?>
<div class="admin-content-shell">
    <div class="admin-page-header">
        <div class="admin-page-header__title">
            <h1><i class="fa-solid fa-folder-tree text-indigo-400 mr-2"></i> <?= sanitize(__('blog.admin.categories')) ?></h1>
        </div>
    </div>

    <div class="admin-grid-2col">
        <div class="admin-card">
            <div class="admin-card__header">
                <h2 class="admin-card__title"><?= sanitize(__('blog.admin.categories')) ?> (<?= count($categories) ?>)</h2>
            </div>
            <div class="p-4">
                <?php if (empty($categories)): ?>
                    <p class="text-sm text-muted-foreground"><?= sanitize(__('blog.common.no_records')) ?></p>
                <?php else: ?>
                    <ul class="space-y-2">
                        <?php
                        $renderCategoryTree = function (array $cats, int $level = 0) use (&$renderCategoryTree, $categories): void {
                            foreach ($cats as $cat):
                        ?>
                                <li class="p-3 rounded-lg border border-white/10 bg-white/5 flex items-center justify-between tree-level-<?= min($level, 5) ?>">
                                    <div class="flex items-center gap-2">
                                        <span class="w-3 h-3 rounded-full blog-cat-dot" data-dynamic-bg="<?= sanitize($cat->getColor()) ?>" data-bg-color="<?= sanitize($cat->getColor()) ?>"></span>
                                        <strong><?= sanitize($cat->getName()) ?></strong>
                                        <span class="text-xs text-muted-foreground font-mono">/<?= sanitize($cat->getSlug()) ?></span>
                                        <span class="badge badge--neutral text-xs"><?= $cat->getPostCount() ?> <?= sanitize(__('blog.admin.posts')) ?></span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <form action="<?= sanitize(route('admin.blog.categories.delete')) ?>" method="POST" class="inline">
                                            <input type="hidden" name="_method" value="DELETE" />
                                            <input type="hidden" name="id" value="<?= $cat->getId() ?>" />
                                            <button type="submit" class="btn btn--danger btn--xs" data-confirm="<?= sanitize(__('blog.admin.confirm_delete')) ?>">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </li>
                                <?php if (!empty($cat->getChildren())): ?>
                                    <?php $renderCategoryTree($cat->getChildren(), $level + 1); ?>
                                <?php endif; ?>
                        <?php
                            endforeach;
                        };
                        $renderCategoryTree($tree, 0);
                        ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card__header">
                <h2 class="admin-card__title"><?= sanitize(__('blog.admin.save')) ?> <?= sanitize(__('blog.admin.categories')) ?></h2>
            </div>
            <form action="<?= sanitize(route('admin.blog.categories.save')) ?>" method="POST" class="p-4 space-y-4">
                <div>
                    <label for="cat_name" class="admin-form-label"><?= sanitize(__('blog.admin.category_name')) ?> *</label>
                    <input type="text" name="name" id="cat_name" required class="admin-form-input" />
                </div>

                <div>
                    <label for="cat_slug" class="admin-form-label"><?= sanitize(__('blog.admin.category_slug')) ?></label>
                    <input type="text" name="slug" id="cat_slug" placeholder="<?= sanitize(__('blog.admin.auto_slug_placeholder')) ?>" class="admin-form-input" />
                </div>

                <div>
                    <label for="cat_parent" class="admin-form-label"><?= sanitize(__('blog.admin.parent_category')) ?></label>
                    <select name="parent_id" id="cat_parent" class="admin-form-select">
                        <option value=""><?= sanitize(__('blog.admin.none_parent')) ?></option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c->getId() ?>"><?= sanitize($c->getName()) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="cat_color" class="admin-form-label"><?= sanitize(__('blog.admin.category_color')) ?></label>
                    <input type="color" name="color" id="cat_color" value="#6366f1" class="admin-form-color" />
                </div>

                <div>
                    <label for="cat_order" class="admin-form-label"><?= sanitize(__('blog.admin.display_order')) ?></label>
                    <input type="number" name="display_order" id="cat_order" value="0" class="admin-form-input" />
                </div>

                <button type="submit" class="btn btn--primary w-full justify-center">
                    <i class="fa-solid fa-save mr-2"></i> <?= sanitize(__('blog.admin.save')) ?>
                </button>
            </form>
        </div>
    </div>
</div>
