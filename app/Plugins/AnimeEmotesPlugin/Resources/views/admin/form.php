<?php

declare(strict_types=1);

$emote = $emote ?? null;
$categories = $categories ?? [];
$isEdit = $emote !== null;
$actionUrl = $isEdit ? route('admin.anime_emotes.update', ['id' => $emote->id]) : route('admin.anime_emotes.store');
?>
<div class="admin-page-container max-w-2xl mx-auto flex flex-col gap-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-wand-magic-sparkles text-pink-400"></i>
                <span><?= sanitize($isEdit ? (string)__('anime_emotes.edit_title') : (string)__('anime_emotes.create_title')) ?></span>
            </h1>
            <p class="text-xs text-muted mt-1"><?= sanitize((string)__('anime_emotes.form_desc')) ?></p>
        </div>
        <a href="<?= sanitize(route('admin.anime_emotes.index')) ?>" class="btn btn--outline btn--sm">
            <i class="fa-solid fa-arrow-left text-xs mr-1.5"></i>
            <span><?= sanitize((string)__('anime_emotes.back_to_list')) ?></span>
        </a>
    </div>

    <form action="<?= sanitize($actionUrl) ?>" method="POST" enctype="multipart/form-data" class="card p-6 rounded-2xl border border-white/10 bg-surface-elevated flex flex-col gap-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="form-group flex flex-col gap-1.5">
                <label for="name" class="text-xs font-semibold text-white"><?= sanitize((string)__('anime_emotes.name_label')) ?> <span class="text-danger">*</span></label>
                <input type="text" id="name" name="name" value="<?= sanitize((string)($emote->name ?? '')) ?>" required placeholder="<?= htmlspecialchars((string)__('anime_emotes.name_placeholder'), ENT_QUOTES, 'UTF-8') ?>" class="form-input w-full" />
            </div>
            <div class="form-group flex flex-col gap-1.5">
                <label for="code" class="text-xs font-semibold text-white"><?= sanitize((string)__('anime_emotes.code_label')) ?> <span class="text-danger">*</span></label>
                <input type="text" id="code" name="code" value="<?= sanitize((string)($emote->code ?? '')) ?>" required placeholder="<?= htmlspecialchars((string)__('anime_emotes.code_placeholder'), ENT_QUOTES, 'UTF-8') ?>" class="form-input w-full font-mono text-pink-300" />
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="form-group flex flex-col gap-1.5">
                <label for="type" class="text-xs font-semibold text-white"><?= sanitize((string)__('anime_emotes.type_label')) ?></label>
                <select id="type" name="type" class="form-select w-full">
                    <option value="emoji" <?= ($emote->type ?? 'emoji') === 'emoji' ? 'selected' : '' ?>><?= sanitize((string)__('anime_emotes.type_emoji')) ?></option>
                    <option value="gif" <?= ($emote->type ?? '') === 'gif' ? 'selected' : '' ?>><?= sanitize((string)__('anime_emotes.type_gif')) ?></option>
                    <option value="sticker" <?= ($emote->type ?? '') === 'sticker' ? 'selected' : '' ?>><?= sanitize((string)__('anime_emotes.type_sticker')) ?></option>
                </select>
            </div>
            <div class="form-group flex flex-col gap-1.5">
                <label for="category_id" class="text-xs font-semibold text-white"><?= sanitize((string)__('anime_emotes.category_label')) ?></label>
                <select id="category_id" name="category_id" class="form-select w-full">
                    <option value=""><?= sanitize((string)__('anime_emotes.no_category')) ?></option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat->id ?>" <?= ($emote->categoryId ?? null) === $cat->id ? 'selected' : '' ?>>
                            <?= sanitize($cat->name) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group flex flex-col gap-1.5">
            <label for="file" class="text-xs font-semibold text-white"><?= sanitize((string)__('anime_emotes.upload_file_label')) ?></label>
            <input type="file" id="file" name="file" accept="image/webp,image/gif,image/png,image/jpeg" class="form-input w-full text-xs" />
            <p class="text-[11px] text-muted m-0"><?= sanitize((string)__('anime_emotes.upload_hint')) ?></p>
        </div>

        <div class="form-group flex flex-col gap-1.5">
            <label for="url" class="text-xs font-semibold text-white"><?= sanitize((string)__('anime_emotes.url_label')) ?></label>
            <input type="text" id="url" name="url" value="<?= sanitize((string)($emote->url ?? '')) ?>" placeholder="<?= htmlspecialchars((string)__('anime_emotes.url_placeholder'), ENT_QUOTES, 'UTF-8') ?>" class="form-input w-full text-xs" />
            <p class="text-[11px] text-muted m-0"><?= sanitize((string)__('anime_emotes.url_hint')) ?></p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="form-group flex flex-col gap-1.5">
                <label for="width" class="text-xs font-semibold text-white"><?= sanitize((string)__('anime_emotes.width_label')) ?></label>
                <input type="number" id="width" name="width" value="<?= (int)($emote->width ?? 32) ?>" min="16" max="300" class="form-input w-full" />
            </div>
            <div class="form-group flex flex-col gap-1.5">
                <label for="height" class="text-xs font-semibold text-white"><?= sanitize((string)__('anime_emotes.height_label')) ?></label>
                <input type="number" id="height" name="height" value="<?= (int)($emote->height ?? 32) ?>" min="16" max="300" class="form-input w-full" />
            </div>
            <div class="form-group flex flex-col gap-1.5">
                <label for="order_num" class="text-xs font-semibold text-white"><?= sanitize((string)__('anime_emotes.order_label')) ?></label>
                <input type="number" id="order_num" name="order_num" value="<?= (int)($emote->orderNum ?? 0) ?>" class="form-input w-full" />
            </div>
        </div>

        <div class="pt-2 flex items-center justify-between border-t border-white/10 mt-2">
            <label class="inline-flex items-center gap-2 cursor-pointer text-xs text-white">
                <input type="checkbox" name="is_active" value="1" <?= ($emote->isActive ?? true) ? 'checked' : '' ?> class="form-checkbox" />
                <span><?= sanitize((string)__('anime_emotes.active_checkbox')) ?></span>
            </label>
            <button type="submit" class="btn btn--primary btn--sm inline-flex items-center gap-2">
                <i class="fa-solid fa-floppy-disk text-xs"></i>
                <span><?= sanitize($isEdit ? (string)__('anime_emotes.update_btn') : (string)__('anime_emotes.save_btn')) ?></span>
            </button>
        </div>
    </form>
</div>
