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
$currentBannerImage = $isEdit ? ($category->banner_image ?? '') : '';
$currentAccessType = $isEdit ? ($category->access_type ?? 'whitelist') : 'whitelist';
$currentLayoutType = $isEdit ? ($category->layout_type ?? 'large') : 'large';
$currentParentId = $isEdit ? (int)($category->parent_id ?? 0) : 0;
$isActive = $isEdit ? (bool)($category->is_active ?? true) : true;
$isPopular = $isEdit ? (bool)($category->is_popular ?? false) : false;
$showOnHomepage = $isEdit ? (bool)($category->show_on_homepage ?? false) : false;
$homepageOrder = $isEdit ? (int)($category->homepage_order ?? 0) : 0;
$homepageVariant = $isEdit ? ($category->homepage_variant ?? 'standard') : 'standard';
$homepageLabel = $isEdit ? ($category->homepage_label ?? '') : '';
$currentSectionKey = $isEdit ? ($category->section_key ?? '') : '';
$currentRoles = is_array($selectedRoles ?? null) ? $selectedRoles : [];
$roleOptions = [
    'admin' => ['label' => __('admin.bulk_dialogs.administrator_role'), 'icon' => 'fa-user-shield', 'class' => 'text-rose-400 border-rose-500/40 bg-rose-500/10'],
    'moderator' => ['label' => __('admin.bulk_dialogs.moderator_role'), 'icon' => 'fa-shield-halved', 'class' => 'text-indigo-400 border-indigo-500/40 bg-indigo-500/10'],
    'member' => ['label' => __('admin.bulk_dialogs.member_role'), 'icon' => 'fa-user', 'class' => 'text-amber-400 border-amber-500/40 bg-amber-500/10'],
];
?>

<div class="admin-panel">
    <div class="admin-panel__header">
        <div class="admin-panel__icon">
            <i class="fa-solid fa-heading"></i>
        </div>
        <div>
            <h2 class="admin-panel__title"><?= sanitize(__('admin.modules.categories.definition')) ?></h2>
            <p class="admin-panel__subtitle"><?= sanitize($isEdit ? __('admin.modules.categories.definition_subtitle_edit') : __('admin.modules.categories.definition_subtitle_add')) ?></p>
        </div>
    </div>

    <?php $multiLangTabsHtml = \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('category_form_name_tabs', ['category' => $category ?? null, 'isEdit' => $isEdit]); ?>
    <?php if ($multiLangTabsHtml !== ''): ?>
        <div class="admin-field-group"><?= $multiLangTabsHtml ?></div>
        <div class="admin-grid-2">
            <div>
                <div class="admin-field-label-row">
                    <label class="admin-field-label" for="inputCatSlug"><?= sanitize(__('admin.modules.categories.slug')) ?></label>
                    <label class="admin-toggle-inline" for="toggleAutoSlug">
                        <span class="admin-field-hint"><?= sanitize(__('admin.modules.categories.auto_slug')) ?></span>
                        <input type="checkbox" id="toggleAutoSlug" <?= $isEdit ? '' : 'checked' ?> class="custom-checkbox">
                    </label>
                </div>
                <div class="admin-field-with-trail">
                    <input type="text" id="inputCatSlug" name="slug" value="<?= sanitize($isEdit ? $category->slug : '') ?>" <?= $isEdit ? '' : 'readonly' ?> placeholder="<?= sanitize(__('admin.modules.categories.slug_placeholder')) ?>" class="admin-field">
                    <span id="slugLockIcon" class="admin-field-trail">
                        <i class="fa-solid <?= $isEdit ? 'fa-lock-open' : 'fa-lock' ?>"></i>
                    </span>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="admin-grid-2">
            <div class="admin-field-group">
                <label class="admin-field-label" for="inputCatName"><?= sanitize(__('admin.modules.categories.name')) ?> *</label>
                <div class="admin-field-with-icon">
                    <span class="admin-field-icon"><i class="fa-solid fa-heading"></i></span>
                    <input type="text" id="inputCatName" name="name" required value="<?= sanitize($isEdit ? localized_value($category->name) : '') ?>" placeholder="<?= sanitize(__('admin.modules.categories.name_placeholder')) ?>" class="admin-field admin-field--with-icon">
                </div>
            </div>
            <div class="admin-field-group">
                <div class="admin-field-label-row">
                    <label class="admin-field-label" for="inputCatSlug"><?= sanitize(__('admin.modules.categories.slug')) ?></label>
                    <label class="admin-toggle-inline" for="toggleAutoSlug">
                        <span class="admin-field-hint"><?= sanitize(__('admin.modules.categories.auto_slug')) ?></span>
                        <input type="checkbox" id="toggleAutoSlug" <?= $isEdit ? '' : 'checked' ?> class="custom-checkbox">
                    </label>
                </div>
                <div class="admin-field-with-trail">
                    <input type="text" id="inputCatSlug" name="slug" value="<?= sanitize($isEdit ? $category->slug : '') ?>" <?= $isEdit ? '' : 'readonly' ?> placeholder="<?= sanitize(__('admin.modules.categories.slug_placeholder')) ?>" class="admin-field">
                    <span id="slugLockIcon" class="admin-field-trail">
                        <i class="fa-solid <?= $isEdit ? 'fa-lock-open' : 'fa-lock' ?>"></i>
                    </span>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="admin-panel">
    <div class="admin-panel__header">
        <div class="admin-panel__icon">
            <i class="fa-solid fa-panorama"></i>
        </div>
        <div>
            <h2 class="admin-panel__title"><?= sanitize(__('admin.modules.categories.banner_title')) ?></h2>
            <p class="admin-panel__subtitle"><?= sanitize(__('admin.modules.categories.banner_subtitle')) ?></p>
        </div>
    </div>

    <div class="admin-cat-banner-grid">
        <div class="admin-cat-banner-preview" id="catBannerPreviewBox" data-placeholder-label="<?= sanitize(__('admin.modules.categories.banner_preview')) ?>">
            <?php if ($currentBannerImage !== ''): ?>
                <img src="<?= sanitize($currentBannerImage) ?>" alt="<?= sanitize(__('admin.modules.categories.banner_preview')) ?>">
            <?php else: ?>
                <div class="admin-cat-banner-placeholder">
                    <i class="fa-regular fa-image"></i>
                    <span><?= sanitize(__('admin.modules.categories.banner_preview')) ?></span>
                </div>
            <?php endif; ?>
        </div>

        <div class="admin-field-group">
            <div>
                <span class="admin-field-label"><?= sanitize(__('admin.modules.categories.banner_preview')) ?></span>
                <p class="admin-field-help"><?= sanitize(__('admin.modules.categories.banner_recommendation')) ?></p>
                <p class="admin-field-help text-xs text-amber-400/90 mt-1 flex items-center gap-1.5">
                    <i class="fa-solid fa-circle-info"></i>
                    <span><?= sanitize(__('admin.modules.categories.banner_usage_note')) ?></span>
                </p>
            </div>
            <div class="fb-upload-zone" id="zone_banner_file">
                <input type="file" name="banner_file" id="banner_file" accept=".jpg,.jpeg,.png,.gif,.webp" class="fb-upload-input" tabindex="-1">
                <div class="fb-upload-idle">
                    <div class="fb-upload-icon-ring"><i class="fa-solid fa-cloud-arrow-up"></i></div>
                    <p class="fb-upload-title"><?= sanitize(__('admin.modules.categories.banner_browse_device')) ?></p>
                    <p class="fb-upload-hint"><?= sanitize(__('admin.modules.categories.image_limits')) ?></p>
                </div>
                <div class="fb-upload-filled hidden">
                    <div class="fb-upload-thumb-wrap"><img class="fb-upload-thumb" src="" alt=""></div>
                    <div class="fb-upload-meta"><span class="fb-upload-fname"></span></div>
                </div>
            </div>
            <div class="admin-field-with-icon">
                <span class="admin-field-icon"><i class="fa-solid fa-link"></i></span>
                <input type="text" id="inputCatBannerImage" name="banner_image_url" value="<?= sanitize($currentBannerImage) ?>" placeholder="<?= sanitize(__('admin.modules.categories.banner_url')) ?>" class="admin-field admin-field--with-icon">
            </div>
        </div>
    </div>
</div>

<div class="admin-panel">
    <div class="admin-panel__header">
        <div class="admin-panel__icon">
            <i class="fa-solid fa-icons"></i>
        </div>
        <div>
            <h2 class="admin-panel__title"><?= sanitize(__('admin.modules.categories.icon_and_image')) ?></h2>
            <p class="admin-panel__subtitle"><?= sanitize(__('admin.modules.categories.icon_subtitle')) ?></p>
        </div>
    </div>

    <div class="admin-grid-2">
        <div class="admin-cat-preview-box">
            <span class="admin-field-hint"><?= sanitize(__('admin.modules.categories.preview')) ?></span>
            <div id="catIconPreviewBox" class="admin-cat-icon-box">
                <i id="previewIconEl" class="fa-solid <?= sanitize($currentIcon) ?>"></i>
                <img id="previewImgEl" src="<?= sanitize($currentImage) ?>" class="<?= $currentImage !== '' ? '' : 'hidden' ?>" alt="<?= sanitize(__('admin.modules.categories.preview')) ?>">
            </div>
            <span id="previewLabelText" class="admin-field-help"><?= sanitize($currentIcon) ?></span>
        </div>

        <div class="admin-field-group">
            <div>
                <label class="admin-field-label" for="searchIconInput"><?= sanitize(__('admin.modules.categories.popular_icons')) ?></label>
                <div class="admin-field-with-icon">
                    <span class="admin-field-icon"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" id="searchIconInput" placeholder="<?= sanitize(__('admin.common.search')) ?>" class="admin-field admin-field--with-icon">
                </div>
                <input type="hidden" name="icon" id="inputCatIcon" value="<?= sanitize($currentIcon) ?>">

                <div id="iconGridContainer" class="admin-cat-icon-grid">
                    <?php foreach ($popularIcons as $ic): ?>
                        <button type="button" data-icon="<?= $ic ?>" class="btn-icon-select admin-cat-icon-btn <?= $currentIcon === $ic ? 'active' : '' ?>">
                            <i class="fa-solid <?= $ic ?>"></i>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="admin-field-group">
                <label class="admin-field-label" for="image_file"><?= sanitize(__('admin.modules.categories.custom_image')) ?></label>
                <p class="admin-field-help text-xs text-slate-400 mb-2">
                    <?= sanitize(__('admin.modules.categories.custom_image_usage_note')) ?>
                </p>
                <div class="fb-upload-zone" id="zone_image_file">
                    <input type="file" name="image_file" id="image_file" accept=".jpg,.jpeg,.png,.gif,.webp" class="fb-upload-input" tabindex="-1">
                    <div class="fb-upload-idle">
                        <div class="fb-upload-icon-ring"><i class="fa-solid fa-cloud-arrow-up"></i></div>
                        <p class="fb-upload-title"><?= sanitize(__('admin.modules.categories.browse_device')) ?></p>
                        <p class="fb-upload-hint"><?= sanitize(__('admin.modules.categories.image_limits')) ?></p>
                    </div>
                    <div class="fb-upload-filled hidden">
                        <div class="fb-upload-thumb-wrap"><img class="fb-upload-thumb" src="" alt=""></div>
                        <div class="fb-upload-meta"><span class="fb-upload-fname"></span></div>
                    </div>
                </div>
                <div class="admin-field-with-icon">
                    <span class="admin-field-icon"><i class="fa-solid fa-image"></i></span>
                    <input type="text" id="inputCatImage" name="image_url" value="<?= sanitize($currentImage) ?>" placeholder="<?= sanitize(__('admin.modules.categories.image_url')) ?>" class="admin-field admin-field--with-icon">
                </div>
            </div>
        </div>
    </div>
</div>

<div class="admin-panel">
    <div class="admin-panel__header">
        <div class="admin-panel__icon">
            <i class="fa-solid fa-sitemap"></i>
        </div>
        <div>
            <h2 class="admin-panel__title"><?= sanitize(__('admin.modules.categories.hierarchy_settings')) ?></h2>
            <p class="admin-panel__subtitle"><?= sanitize(__('admin.modules.categories.hierarchy_subtitle')) ?></p>
        </div>
    </div>

    <div class="admin-grid-2">
        <div class="admin-field-group">
            <label class="admin-field-label" for="selectParentId"><?= sanitize(__('admin.modules.categories.parent')) ?></label>
            <div class="admin-select-wrap admin-field-with-icon">
                <span class="admin-field-icon"><i class="fa-solid fa-sitemap"></i></span>
                <select name="parent_id" id="selectParentId" class="admin-select admin-select--with-icon">
                    <option value="0"><?= sanitize(__('admin.modules.categories.none_selected')) ?></option>
                    <?php foreach ($categories as $cat): ?>
                        <?php if ($isEdit && (int)$cat->id === (int)$category->id) {
                            continue;
                        } ?>
                        <option value="<?= (int)$cat->id ?>" <?= $currentParentId === (int)$cat->id ? 'selected' : '' ?>>
                            <?= sanitize(localized_value($cat->name)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="admin-select-chevron"><i class="fa-solid fa-chevron-down"></i></span>
            </div>
        </div>

        <div class="admin-field-group">
            <label class="admin-field-label" for="selectLayoutType"><?= sanitize(__('admin.modules.categories.layout_mode')) ?></label>
            <div class="admin-select-wrap admin-field-with-icon">
                <span class="admin-field-icon"><i class="fa-solid fa-table-cells-large"></i></span>
                <select name="layout_type" id="selectLayoutType" class="admin-select admin-select--with-icon">
                    <option value="large" <?= $currentLayoutType === 'large' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.categories.large_card')) ?></option>
                    <option value="compact" <?= $currentLayoutType === 'compact' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.categories.compact_card')) ?></option>
                </select>
                <span class="admin-select-chevron"><i class="fa-solid fa-chevron-down"></i></span>
            </div>
        </div>
    </div>
</div>

<div class="admin-panel">
    <div class="admin-panel__header">
        <div class="admin-panel__icon">
            <i class="fa-solid fa-align-left"></i>
        </div>
        <div>
            <h2 class="admin-panel__title"><?= sanitize(__('admin.modules.categories.desc_and_order')) ?></h2>
            <p class="admin-panel__subtitle"><?= sanitize(__('admin.modules.categories.desc_subtitle')) ?></p>
        </div>
    </div>

    <div class="admin-field-group">
        <?php if ($multiLangTabsHtml === ''): ?>
        <div class="admin-field-group">
            <label class="admin-field-label" for="textareaCatDesc"><?= sanitize(__('admin.modules.categories.description')) ?></label>
            <div class="admin-field-with-icon has-textarea">
                <span class="admin-field-icon"><i class="fa-solid fa-align-left"></i></span>
                <textarea id="textareaCatDesc" name="description" rows="3" placeholder="<?= sanitize(__('admin.modules.categories.description_placeholder')) ?>" class="admin-field admin-textarea admin-field--with-icon"><?= sanitize($isEdit ? localized_value($category->description ?? '') : '') ?></textarea>
            </div>
        </div>
        <?php endif; ?>

        <div class="admin-field-group">
            <label class="admin-field-label" for="inputCatOrder"><?= sanitize(__('admin.modules.categories.order')) ?></label>
            <div class="admin-field-with-icon">
                <span class="admin-field-icon"><i class="fa-solid fa-arrow-down-1-9"></i></span>
                <input type="number" id="inputCatOrder" name="order_position" value="<?= (int)($isEdit ? ($category->order_position ?? 0) : 0) ?>" min="0" class="admin-field admin-field--with-icon">
            </div>
        </div>
    </div>
</div>

<div class="admin-panel">
    <div class="admin-panel__header">
        <div class="admin-panel__icon">
            <i class="fa-solid fa-star"></i>
        </div>
        <div>
            <h2 class="admin-panel__title"><?= sanitize(__('admin.modules.categories.showcase_title')) ?></h2>
            <p class="admin-panel__subtitle"><?= sanitize(__('admin.modules.categories.showcase_subtitle')) ?></p>
        </div>
    </div>

    <div class="admin-field-group">
        <label class="admin-toggle-row mb-4" for="cat_show_on_homepage">
            <div>
                <h3 class="admin-panel__title flex items-center gap-2">
                    <span><?= sanitize(__('admin.modules.categories.show_on_homepage')) ?></span>
                    <i class="fa-solid fa-star text-amber-400"></i>
                </h3>
                <p class="admin-panel__subtitle"><?= sanitize(__('admin.modules.categories.show_on_homepage_help')) ?></p>
            </div>
            <span class="admin-toggle">
                <input type="checkbox" name="show_on_homepage" id="cat_show_on_homepage" value="1" <?= $showOnHomepage ? 'checked' : '' ?> class="admin-toggle__input">
                <span class="admin-toggle__track" aria-hidden="true"></span>
            </span>
        </label>

        <div class="admin-grid-3">
            <div class="admin-field-group">
                <label class="admin-field-label" for="inputHomepageOrder"><?= sanitize(__('admin.modules.categories.homepage_order')) ?></label>
                <div class="admin-field-with-icon">
                    <span class="admin-field-icon"><i class="fa-solid fa-arrow-down-1-9"></i></span>
                    <input type="number" id="inputHomepageOrder" name="homepage_order" value="<?= (int)$homepageOrder ?>" min="0" class="admin-field admin-field--with-icon">
                </div>
                <p class="admin-field-help"><?= sanitize(__('admin.modules.categories.homepage_order_help')) ?></p>
            </div>

            <div class="admin-field-group">
                <label class="admin-field-label" for="selectHomepageVariant"><?= sanitize(__('admin.modules.categories.homepage_variant')) ?></label>
                <div class="admin-select-wrap admin-field-with-icon">
                    <span class="admin-field-icon"><i class="fa-solid fa-layer-group"></i></span>
                    <select name="homepage_variant" id="selectHomepageVariant" class="admin-select admin-select--with-icon">
                        <option value="standard" <?= $homepageVariant === 'standard' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.categories.variant_standard')) ?></option>
                        <option value="anime" <?= $homepageVariant === 'anime' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.categories.variant_anime')) ?></option>
                    </select>
                    <span class="admin-select-chevron"><i class="fa-solid fa-chevron-down"></i></span>
                </div>
                <p class="admin-field-help"><?= sanitize(__('admin.modules.categories.variant_help')) ?></p>
            </div>

            <div class="admin-field-group">
                <label class="admin-field-label" for="inputHomepageLabel"><?= sanitize(__('admin.modules.categories.homepage_label')) ?></label>
                <div class="admin-field-with-icon">
                    <span class="admin-field-icon"><i class="fa-solid fa-tag"></i></span>
                    <input type="text" id="inputHomepageLabel" name="homepage_label" value="<?= sanitize($homepageLabel) ?>" placeholder="<?= sanitize(__('admin.modules.categories.homepage_label_placeholder')) ?>" class="admin-field admin-field--with-icon">
                </div>
                <p class="admin-field-help"><?= sanitize(__('admin.modules.categories.homepage_label_help')) ?></p>
            </div>
        </div>

        <div class="admin-field-group mt-3">
            <label class="admin-field-label" for="selectSectionKey"><?= sanitize(__('admin.modules.categories.section_group')) ?></label>
            <div class="admin-select-wrap admin-field-with-icon">
                <span class="admin-field-icon"><i class="fa-solid fa-folder-tree"></i></span>
                <select name="section_key" id="selectSectionKey" class="admin-select admin-select--with-icon">
                    <option value="" <?= $currentSectionKey === '' ? 'selected' : '' ?>>-- <?= sanitize(__('admin.modules.categories.section_auto')) ?> --</option>
                    <option value="community" <?= $currentSectionKey === 'community' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.categories.section_community')) ?></option>
                    <option value="daily" <?= $currentSectionKey === 'daily' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.categories.section_daily')) ?></option>
                    <option value="technology" <?= $currentSectionKey === 'technology' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.categories.section_technology')) ?></option>
                    <option value="culture" <?= $currentSectionKey === 'culture' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.categories.section_culture')) ?></option>
                    <option value="gaming" <?= $currentSectionKey === 'gaming' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.categories.section_gaming')) ?></option>
                    <option value="anime_general" <?= $currentSectionKey === 'anime_general' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.categories.section_anime_general')) ?></option>
                    <option value="anime_titles" <?= $currentSectionKey === 'anime_titles' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.categories.section_anime_titles')) ?></option>
                    <option value="other" <?= $currentSectionKey === 'other' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.categories.section_other')) ?></option>
                </select>
                <span class="admin-select-chevron"><i class="fa-solid fa-chevron-down"></i></span>
            </div>
            <p class="admin-field-help"><?= sanitize(__('admin.modules.categories.section_group_help')) ?></p>
        </div>
    </div>
</div>

<div class="admin-panel">
    <div class="admin-panel__header">
        <div class="admin-panel__icon">
            <i class="fa-solid fa-user-shield"></i>
        </div>
        <div>
            <h2 class="admin-panel__title"><?= sanitize(__('admin.modules.categories.permissions')) ?></h2>
            <p class="admin-panel__subtitle"><?= sanitize(__('admin.modules.categories.permissions_subtitle')) ?></p>
        </div>
    </div>

    <div class="admin-field-group">
        <div class="admin-field-group">
            <label class="admin-field-label" for="selectCatAccess"><?= sanitize(__('admin.modules.categories.access_permission')) ?></label>
            <div class="admin-select-wrap admin-field-with-icon">
                <span class="admin-field-icon"><i class="fa-solid fa-shield-halved"></i></span>
                <select name="access_type" id="selectCatAccess" class="admin-select admin-select--with-icon">
                    <option value="whitelist" <?= $currentAccessType === 'whitelist' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.categories.allowed')) ?></option>
                    <option value="blacklist" <?= $currentAccessType === 'blacklist' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.categories.blocked')) ?></option>
                </select>
                <span class="admin-select-chevron"><i class="fa-solid fa-chevron-down"></i></span>
            </div>
        </div>

        <fieldset class="admin-field-group">
            <legend class="admin-field-label"><?= sanitize(__('admin.modules.categories.bulk_set_roles')) ?></legend>
            <div class="admin-cat-role-grid">
                <?php foreach ($roleOptions as $roleValue => $roleOption): ?>
                    <label class="admin-cat-role-card" for="role_opt_<?= sanitize($roleValue) ?>">
                        <input type="checkbox" id="role_opt_<?= sanitize($roleValue) ?>" name="allowed_roles[]" value="<?= sanitize($roleValue) ?>" <?= in_array($roleValue, $currentRoles, true) ? 'checked' : '' ?> class="custom-checkbox">
                        <i class="fa-solid <?= sanitize($roleOption['icon']) ?>"></i>
                        <span class="admin-field-label"><?= sanitize((string)$roleOption['label']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
    </div>
</div>

<?= \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('category_form_seo', $isEdit && $category->id !== null ? (int)$category->id : null) ?>

<div class="admin-cat-status-grid">
    <div class="admin-panel">
        <label class="admin-toggle-row" for="cat_is_active">
            <div>
                <h3 class="admin-panel__title"><?= sanitize(__('admin.modules.categories.status_active')) ?></h3>
                <p class="admin-panel__subtitle"><?= sanitize(__('admin.modules.categories.status_active_help')) ?></p>
            </div>
            <span class="admin-toggle">
                <input type="checkbox" name="is_active" id="cat_is_active" value="1" <?= $isActive ? 'checked' : '' ?> class="admin-toggle__input">
                <span class="admin-toggle__track" aria-hidden="true"></span>
            </span>
        </label>
    </div>

    <div class="admin-panel">
        <label class="admin-toggle-row" for="cat_is_popular">
            <div>
                <h3 class="admin-panel__title">
                    <span><?= sanitize(__('admin.modules.categories.status_popular')) ?></span>
                    <i class="fa-solid fa-fire text-rose-500"></i>
                </h3>
                <p class="admin-panel__subtitle"><?= sanitize(__('admin.modules.categories.status_popular_help')) ?></p>
            </div>
            <span class="admin-toggle">
                <input type="checkbox" name="is_popular" id="cat_is_popular" value="1" <?= $isPopular ? 'checked' : '' ?> class="admin-toggle__input">
                <span class="admin-toggle__track" aria-hidden="true"></span>
            </span>
        </label>
    </div>
</div>
