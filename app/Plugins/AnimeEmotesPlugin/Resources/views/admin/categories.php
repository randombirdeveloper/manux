<?php

declare(strict_types=1);

$categories = $categories ?? [];
?>
<div class="admin-page-container flex flex-col gap-6">
    <div class="flex items-center justify-between flex-wrap gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-folder text-purple-400"></i>
                <span><?= sanitize((string)__('anime_emotes.categories_title')) ?></span>
            </h1>
            <p class="text-xs text-muted mt-1"><?= sanitize((string)__('anime_emotes.categories_desc')) ?></p>
        </div>
        <a href="<?= sanitize(route('admin.anime_emotes.index')) ?>" class="btn btn--outline btn--sm">
            <i class="fa-solid fa-arrow-left text-xs mr-1.5"></i>
            <span><?= sanitize((string)__('anime_emotes.back_to_list')) ?></span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1">
            <form action="<?= sanitize(route('admin.anime_emotes.categories.store')) ?>" method="POST" class="card p-5 rounded-2xl border border-white/10 bg-surface-elevated flex flex-col gap-4">
                <h3 class="text-sm font-semibold text-white m-0 flex items-center gap-2">
                    <i class="fa-solid fa-plus text-xs text-purple-400"></i>
                    <span><?= sanitize((string)__('anime_emotes.add_category')) ?></span>
                </h3>
                <div class="form-group flex flex-col gap-1.5">
                    <label for="name" class="text-xs font-semibold text-white"><?= sanitize((string)__('anime_emotes.category_name')) ?> <span class="text-danger">*</span></label>
                    <input type="text" id="name" name="name" required placeholder="<?= htmlspecialchars((string)__('anime_emotes.cat_name_placeholder'), ENT_QUOTES, 'UTF-8') ?>" class="form-input w-full" />
                </div>
                <div class="form-group flex flex-col gap-1.5">
                    <label for="slug" class="text-xs font-semibold text-white"><?= sanitize((string)__('anime_emotes.category_slug')) ?></label>
                    <input type="text" id="slug" name="slug" placeholder="<?= htmlspecialchars((string)__('anime_emotes.cat_slug_placeholder'), ENT_QUOTES, 'UTF-8') ?>" class="form-input w-full" />
                </div>
                <div class="form-group flex flex-col gap-1.5">
                    <label for="icon" class="text-xs font-semibold text-white"><?= sanitize((string)__('anime_emotes.category_icon')) ?></label>
                    <input type="text" id="icon" name="icon" placeholder="<?= htmlspecialchars((string)__('anime_emotes.cat_icon_placeholder'), ENT_QUOTES, 'UTF-8') ?>" class="form-input w-full" />
                </div>
                <div class="form-group flex flex-col gap-1.5">
                    <label for="order_num" class="text-xs font-semibold text-white"><?= sanitize((string)__('anime_emotes.order_label')) ?></label>
                    <input type="number" id="order_num" name="order_num" value="0" class="form-input w-full" />
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-white/10">
                    <label class="inline-flex items-center gap-2 cursor-pointer text-xs text-white">
                        <input type="checkbox" name="is_active" value="1" checked class="form-checkbox" />
                        <span><?= sanitize((string)__('anime_emotes.active_checkbox')) ?></span>
                    </label>
                    <button type="submit" class="btn btn--primary btn--sm inline-flex items-center gap-2">
                        <i class="fa-solid fa-plus text-xs"></i>
                        <span><?= sanitize((string)__('anime_emotes.save_btn')) ?></span>
                    </button>
                </div>
            </form>
        </div>

        <div class="lg:col-span-2">
            <div class="card p-0 rounded-2xl border border-white/10 bg-surface-elevated overflow-hidden">
                <div class="p-4 border-b border-white/10">
                    <h3 class="text-sm font-semibold text-white m-0"><?= sanitize((string)__('anime_emotes.categories_list')) ?></h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-white/10 bg-white/[0.02] text-muted">
                                <th scope="col" class="py-3 px-4"><?= sanitize((string)__('anime_emotes.id')) ?></th>
                                <th scope="col" class="py-3 px-4"><?= sanitize((string)__('anime_emotes.name')) ?></th>
                                <th scope="col" class="py-3 px-4"><?= sanitize((string)__('anime_emotes.category_slug')) ?></th>
                                <th scope="col" class="py-3 px-4"><?= sanitize((string)__('anime_emotes.category_icon')) ?></th>
                                <th scope="col" class="py-3 px-4 text-center"><?= sanitize((string)__('anime_emotes.order_label')) ?></th>
                                <th scope="col" class="py-3 px-4 text-right"><?= sanitize((string)__('anime_emotes.actions')) ?></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5">
                            <?php if (empty($categories)): ?>
                                <tr>
                                    <td colspan="6" class="py-10 text-center text-muted">
                                        <?= sanitize((string)__('anime_emotes.no_categories_found')) ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($categories as $cat): ?>
                                    <tr class="hover:bg-white/[0.02] transition-colors">
                                        <td class="py-3 px-4 text-muted font-mono"><?= $cat->id ?></td>
                                        <td class="py-3 px-4 text-white font-medium"><?= sanitize($cat->name) ?></td>
                                        <td class="py-3 px-4 font-mono text-muted"><?= sanitize($cat->slug) ?></td>
                                        <td class="py-3 px-4 text-muted">
                                            <?php if ($cat->icon): ?>
                                                <i class="<?= sanitize($cat->icon) ?> mr-1"></i> <?= sanitize($cat->icon) ?>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-4 text-center font-mono"><?= $cat->orderNum ?></td>
                                        <td class="py-3 px-4 text-right">
                                            <form action="<?= sanitize(route('admin.anime_emotes.categories.delete', ['id' => $cat->id])) ?>" method="POST" class="inline" data-confirm="<?= sanitize((string)__('anime_emotes.delete_category_confirm_title')) ?>" <?= confirmation_dataset(route('admin.anime_emotes.categories.delete', ['id' => $cat->id]), 'DELETE') ?>>
                                                <button type="submit" class="btn btn--ghost btn--xs text-danger hover:text-red-400">
                                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
