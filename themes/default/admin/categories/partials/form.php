<?php

declare(strict_types=1);

$isEdit = isset($category) && $category !== null;
$popularIcons = [
    'fa-folder', 'fa-comments', 'fa-layer-group', 'fa-tags', 'fa-laptop-code', 'fa-gamepad',
    'fa-heart', 'fa-shield-halved', 'fa-star', 'fa-lightbulb', 'fa-book', 'fa-newspaper',
    'fa-bullhorn', 'fa-rocket', 'fa-fire', 'fa-wrench', 'fa-gear', 'fa-globe',
    'fa-headset', 'fa-music', 'fa-camera', 'fa-video', 'fa-cart-shopping', 'fa-chart-line',
    'fa-graduation-cap', 'fa-trophy', 'fa-gem', 'fa-bolt', 'fa-code', 'fa-terminal',
    'fa-bug', 'fa-circle-question', 'fa-circle-info', 'fa-thumbs-up', 'fa-compass', 'fa-magnifying-glass',
    'fa-image', 'fa-lock', 'fa-box', 'fa-palette', 'fa-phone', 'fa-paper-plane',
    'fa-gift', 'fa-cloud', 'fa-bell', 'fa-briefcase', 'fa-user-group', 'fa-brain'
];

$currentIcon = $isEdit ? ($category->icon ?? 'fa-folder') : 'fa-folder';
$currentImage = $isEdit ? ($category->image ?? '') : '';
$currentAccessType = $isEdit ? ($category->access_type ?? 'whitelist') : 'whitelist';
$currentLayoutType = $isEdit ? ($category->layout_type ?? 'large') : 'large';
$currentParentId = $isEdit ? (int)($category->parent_id ?? 0) : 0;
$isActive = $isEdit ? (bool)($category->is_active ?? true) : true;
$isPopular = $isEdit ? (bool)($category->is_popular ?? false) : false;
$currentRoles = is_array($selectedRoles ?? null) ? $selectedRoles : [];
$roleOptions = [
    'admin' => ['label' => __('admin.bulk_dialogs.administrator_role'), 'icon' => 'fa-user-shield', 'class' => 'text-rose-400 border-rose-500/40 bg-rose-500/10'],
    'moderator' => ['label' => __('admin.bulk_dialogs.moderator_role'), 'icon' => 'fa-shield-halved', 'class' => 'text-indigo-400 border-indigo-500/40 bg-indigo-500/10'],
    'member' => ['label' => __('admin.bulk_dialogs.member_role'), 'icon' => 'fa-user', 'class' => 'text-amber-400 border-amber-500/40 bg-amber-500/10'],
];
?>

<div class="bg-dark-surface border border-dark-border/60 rounded-2xl p-6 sm:p-7 shadow-sm space-y-5">
    <div class="flex items-center gap-3 pb-3 border-b border-dark-border/60">
        <div class="w-8 h-8 rounded-xl bg-brand-500/10 text-brand-500 flex items-center justify-center text-sm shrink-0">
            <i class="fa-solid fa-heading"></i>
        </div>
        <div>
            <h2 class="text-sm font-bold text-dark-text m-0"><?= sanitize(__('admin.modules.categories.definition')) ?></h2>
            <p class="text-[11px] text-dark-muted m-0 mt-0.5"><?= sanitize($isEdit ? __('admin.modules.categories.definition_subtitle_edit') : __('admin.modules.categories.definition_subtitle_add')) ?></p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                <span><?= sanitize(__('admin.modules.categories.name')) ?></span>
                <span class="text-rose-500">*</span>
            </label>
            <input type="text" id="inputCatName" name="name" required value="<?= sanitize($isEdit ? $category->name : '') ?>" placeholder="<?= sanitize(__('admin.modules.categories.name_placeholder')) ?>"
                   class="w-full bg-dark-bg border border-dark-border/60 rounded-xl px-4 py-2.5 text-xs text-dark-text placeholder:text-dark-muted focus:outline-none focus:border-brand-500 transition-colors shadow-inner">
        </div>

        <div>
            <div class="flex items-center justify-between mb-2">
                <label class="text-xs font-semibold uppercase tracking-wider text-dark-muted flex items-center gap-2 m-0">
                    <span><?= sanitize(__('admin.modules.categories.slug')) ?></span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer select-none group">
                    <span class="text-xs font-semibold text-dark-muted group-hover:text-dark-text transition-colors"><?= sanitize(__('admin.modules.categories.auto_slug')) ?></span>
                    <div class="relative inline-flex items-center shrink-0">
                        <input type="checkbox" id="toggleAutoSlug" <?= $isEdit ? '' : 'checked' ?> class="sr-only peer">
                        <div class="custom-switch-track switch-brand"></div>
                    </div>
                </label>
            </div>
            <div class="relative">
                <input type="text" id="inputCatSlug" name="slug" value="<?= sanitize($isEdit ? $category->slug : '') ?>" <?= $isEdit ? '' : 'readonly' ?> placeholder="<?= sanitize(__('admin.modules.categories.slug_placeholder')) ?>"
                       class="w-full bg-dark-bg border border-dark-border/60 rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-colors shadow-inner font-mono text-brand-500">
                <span id="slugLockIcon" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none">
                    <i class="fa-solid <?= $isEdit ? 'fa-lock-open text-amber-500' : 'fa-lock text-emerald-500' ?>"></i>
                </span>
            </div>
        </div>
    </div>
</div>

<div class="bg-dark-surface border border-dark-border/60 rounded-2xl p-6 sm:p-7 shadow-sm space-y-5">
    <div class="flex items-center gap-3 pb-3 border-b border-dark-border/60">
        <div class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-500 flex items-center justify-center text-sm shrink-0">
            <i class="fa-solid fa-icons"></i>
        </div>
        <div>
            <h2 class="text-sm font-bold text-dark-text m-0"><?= sanitize(__('admin.modules.categories.icon_and_image')) ?></h2>
            <p class="text-[11px] text-dark-muted m-0 mt-0.5"><?= sanitize(__('admin.modules.categories.icon_subtitle')) ?></p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
        <div class="md:col-span-4 flex flex-col items-center justify-center p-6 bg-dark-bg/60 border border-dark-border/60 rounded-2xl text-center space-y-3">
            <span class="text-[11px] font-bold text-dark-muted uppercase tracking-wider"><?= sanitize(__('admin.modules.categories.preview')) ?></span>
            <div id="catIconPreviewBox" class="w-20 h-20 rounded-2xl bg-gradient-to-br from-brand-600 to-indigo-700 flex items-center justify-center text-white text-3xl shadow-xl shadow-brand-600/30 overflow-hidden relative group">
                <i id="previewIconEl" class="fa-solid <?= sanitize($currentIcon) ?>"></i>
                <img id="previewImgEl" src="<?= sanitize($currentImage) ?>" class="w-full h-full object-cover <?= $currentImage !== '' ? '' : 'hidden' ?>" alt="<?= sanitize(__('admin.modules.categories.preview')) ?>">
            </div>
            <span id="previewLabelText" class="text-xs font-semibold text-dark-text truncate max-w-full font-mono"><?= sanitize($currentIcon) ?></span>
        </div>

        <div class="md:col-span-8 space-y-5">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2">
                    <?= sanitize(__('admin.modules.categories.popular_icons')) ?>
                </label>
                <div class="flex items-center gap-2 mb-3">
                    <div class="relative flex-1">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-dark-muted text-xs"></i>
                        <input type="text" id="searchIconInput" placeholder="<?= sanitize(__('admin.common.search')) ?>"
                               class="w-full bg-dark-bg border border-dark-border/60 rounded-xl pl-9 pr-4 py-2 text-xs text-dark-text placeholder:text-dark-muted focus:outline-none focus:border-brand-500 transition-colors">
                    </div>
                    <input type="hidden" name="icon" id="inputCatIcon" value="<?= sanitize($currentIcon) ?>">
                </div>

                <div id="iconGridContainer" class="grid grid-cols-8 sm:grid-cols-12 gap-1.5 p-3 bg-dark-bg/60 border border-dark-border/60 rounded-xl max-h-40 overflow-y-auto">
                    <?php foreach ($popularIcons as $ic): ?>
                        <button type="button" data-icon="<?= $ic ?>"
                                class="btn-icon-select w-8 h-8 rounded-lg flex items-center justify-center text-xs transition-all cursor-pointer <?= $currentIcon === $ic ? 'bg-brand-600 text-white shadow-md' : 'text-dark-muted hover:text-dark-text hover:bg-dark-hover' ?>">
                            <i class="fa-solid <?= $ic ?>"></i>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="pt-4 border-t border-dark-border/60 space-y-4">
                <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted m-0">
                    <?= sanitize(__('admin.modules.categories.custom_image')) ?>
                </label>

                <div class="fb-upload-zone" id="zone_image_file">
                    <input type="file" name="image_file" id="image_file" accept=".jpg,.jpeg,.png,.gif,.webp" class="fb-upload-input" tabindex="-1">
                    <div class="fb-upload-idle">
                        <div class="fb-upload-icon-ring">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                        </div>
                        <p class="fb-upload-title"><?= sanitize(__('admin.modules.categories.browse_device')) ?></p>
                        <p class="fb-upload-hint"><?= sanitize(__('admin.modules.categories.image_limits')) ?></p>
                    </div>
                    <div class="fb-upload-filled hidden">
                        <div class="fb-upload-thumb-wrap">
                            <img class="fb-upload-thumb" src="" alt="">
                        </div>
                        <div class="fb-upload-meta">
                            <span class="fb-upload-fname"></span>
                        </div>
                    </div>
                </div>

                <div class="relative">
                    <input type="text" id="inputCatImage" name="image_url" value="<?= sanitize($currentImage) ?>" placeholder="<?= sanitize(__('admin.modules.categories.image_url')) ?>"
                           class="w-full bg-dark-bg border border-dark-border/60 rounded-xl px-4 py-2 text-xs text-dark-text placeholder:text-dark-muted focus:outline-none focus:border-brand-500 transition-colors">
                </div>
            </div>
        </div>
    </div>
</div>

<div class="bg-dark-surface border border-dark-border/60 rounded-2xl p-6 sm:p-7 shadow-sm space-y-5">
    <div class="flex items-center gap-3 pb-3 border-b border-dark-border/60">
        <div class="w-8 h-8 rounded-xl bg-blue-500/10 text-blue-500 flex items-center justify-center text-sm shrink-0">
            <i class="fa-solid fa-sitemap"></i>
        </div>
        <div>
            <h2 class="text-sm font-bold text-dark-text m-0"><?= sanitize(__('admin.modules.categories.hierarchy_settings')) ?></h2>
            <p class="text-[11px] text-dark-muted m-0 mt-0.5"><?= sanitize(__('admin.modules.categories.hierarchy_subtitle')) ?></p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2">
                <?= sanitize(__('admin.modules.categories.parent')) ?>
            </label>
            <select name="parent_id" class="w-full bg-dark-bg border border-dark-border/60 rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-colors">
                <option value="0"><?= sanitize(__('admin.modules.categories.none_selected')) ?></option>
                <?php foreach ($categories as $cat): ?>
                    <?php if ($isEdit && (int)$cat->id === (int)$category->id) continue; ?>
                    <option value="<?= (int)$cat->id ?>" <?= $currentParentId === (int)$cat->id ? 'selected' : '' ?>>
                        <?= sanitize($cat->name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2">
                <?= sanitize(__('admin.modules.categories.layout_mode')) ?>
            </label>
            <select name="layout_type" class="w-full bg-dark-bg border border-dark-border/60 rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-colors">
                <option value="large" <?= $currentLayoutType === 'large' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.categories.large_card')) ?></option>
                <option value="compact" <?= $currentLayoutType === 'compact' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.categories.compact_card')) ?></option>
            </select>
        </div>
    </div>
</div>

<div class="bg-dark-surface border border-dark-border/60 rounded-2xl p-6 sm:p-7 shadow-sm space-y-5">
    <div class="flex items-center gap-3 pb-3 border-b border-dark-border/60">
        <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-sm shrink-0">
            <i class="fa-solid fa-align-left"></i>
        </div>
        <div>
            <h2 class="text-sm font-bold text-dark-text m-0"><?= sanitize(__('admin.modules.categories.desc_and_order')) ?></h2>
            <p class="text-[11px] text-dark-muted m-0 mt-0.5"><?= sanitize(__('admin.modules.categories.desc_subtitle')) ?></p>
        </div>
    </div>

    <div class="space-y-4">
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2">
                <?= sanitize(__('admin.modules.categories.description')) ?>
            </label>
            <textarea name="description" rows="3" placeholder="<?= sanitize(__('admin.modules.categories.description_placeholder')) ?>"
                      class="w-full bg-dark-bg border border-dark-border/60 rounded-xl px-4 py-2.5 text-xs text-dark-text placeholder:text-dark-muted focus:outline-none focus:border-brand-500 transition-colors shadow-inner"><?= sanitize($isEdit ? ($category->description ?? '') : '') ?></textarea>
        </div>

        <div class="w-full md:w-1/3">
            <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2">
                <?= sanitize(__('admin.modules.categories.order')) ?>
            </label>
            <input type="number" name="order_position" value="<?= (int)($isEdit ? ($category->order_position ?? 0) : 0) ?>" min="0"
                   class="w-full bg-dark-bg border border-dark-border/60 rounded-xl px-4 py-2 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-colors">
        </div>
    </div>
</div>

<div class="bg-dark-surface border border-dark-border/60 rounded-2xl p-6 sm:p-7 shadow-sm space-y-5">
    <div class="flex items-center gap-3 pb-3 border-b border-dark-border/60">
        <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-sm shrink-0">
            <i class="fa-solid fa-user-shield"></i>
        </div>
        <div>
            <h2 class="text-sm font-bold text-dark-text m-0"><?= sanitize(__('admin.modules.categories.permissions')) ?></h2>
            <p class="text-[11px] text-dark-muted m-0 mt-0.5"><?= sanitize(__('admin.modules.categories.permissions_subtitle')) ?></p>
        </div>
    </div>

    <div class="space-y-4">
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2">
                <?= sanitize(__('admin.modules.categories.access_permission')) ?>
            </label>
            <select name="access_type" class="w-full bg-dark-bg border border-dark-border/60 rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-colors">
                <option value="whitelist" <?= $currentAccessType === 'whitelist' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.categories.allowed')) ?></option>
                <option value="blacklist" <?= $currentAccessType === 'blacklist' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.categories.blocked')) ?></option>
            </select>
        </div>

        <fieldset class="space-y-2">
            <legend class="text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2">
                <?= sanitize(__('admin.modules.categories.bulk_set_roles')) ?>
            </legend>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <?php foreach ($roleOptions as $roleValue => $roleOption): ?>
                    <label class="flex items-center gap-3 p-3 rounded-xl border cursor-pointer transition-all <?= $roleOption['class'] ?>">
                        <input type="checkbox" name="allowed_roles[]" value="<?= sanitize($roleValue) ?>" <?= in_array($roleValue, $currentRoles, true) ? 'checked' : '' ?> class="w-4 h-4 rounded accent-brand-600">
                        <i class="fa-solid <?= sanitize($roleOption['icon']) ?>"></i>
                        <span class="text-xs font-bold"><?= sanitize((string)$roleOption['label']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
    </div>
</div>

<?= \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('category_form_seo', $isEdit && $category->id !== null ? (int)$category->id : null) ?>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div class="bg-dark-surface border border-dark-border/60 rounded-2xl p-6 sm:p-7 shadow-sm flex items-center justify-between">
        <div>
            <h2 class="text-sm font-bold text-dark-text m-0"><?= sanitize(__('admin.modules.categories.status_active')) ?></h2>
            <p class="text-[11px] text-dark-muted m-0 mt-0.5"><?= sanitize(__('admin.modules.categories.status_active_help')) ?></p>
        </div>
        <label class="relative inline-flex items-center cursor-pointer">
            <input type="checkbox" name="is_active" value="1" <?= $isActive ? 'checked' : '' ?> class="sr-only peer">
            <div class="custom-switch-track switch-brand"></div>
        </label>
    </div>

    <div class="bg-dark-surface border border-dark-border/60 rounded-2xl p-6 sm:p-7 shadow-sm flex items-center justify-between">
        <div>
            <h2 class="text-sm font-bold text-dark-text m-0 flex items-center gap-2">
                <span><?= sanitize(__('admin.modules.categories.status_popular')) ?></span>
                <i class="fa-solid fa-fire text-xs text-[#eb1536]"></i>
            </h2>
            <p class="text-[11px] text-dark-muted m-0 mt-0.5"><?= sanitize(__('admin.modules.categories.status_popular_help')) ?></p>
        </div>
        <label class="relative inline-flex items-center cursor-pointer">
            <input type="checkbox" name="is_popular" value="1" <?= $isPopular ? 'checked' : '' ?> class="sr-only peer">
            <div class="custom-switch-track switch-brand"></div>
        </label>
    </div>
</div>
