<?php

declare(strict_types=1);

if (!$isSelf) {
    return;
}
?>
<div class="profile-cover-picker-panel hidden" id="profile-cover-picker-panel">
    <div class="profile-cover-picker-header">
        <div>
            <h3 class="page-title text-sm m-0"><?= sanitize(__('theme.profile.change_cover')) ?></h3>
            <p class="text-xs text-muted m-0 mt-0.5"><?= sanitize(__('theme.profile.preset_cover_hint')) ?></p>
        </div>
        <button type="button" class="btn btn--ghost btn--sm" id="btn-close-cover-picker" aria-label="<?= sanitize(__('theme.profile.close')) ?>">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <div class="profile-cover-tabs preset-main-tabs-group border-b border-subtle pb-3 mb-4" role="tablist">
        <button type="button"
                class="profile-cover-tab-btn cover-preset-tab-btn btn btn--sm <?= ($coverType === 'image') ? 'btn--primary is-active' : 'btn--outline' ?>"
                data-cover-tab="anime-manga"
                role="tab"
                aria-selected="<?= ($coverType === 'image') ? 'true' : 'false' ?>">
            <i class="fa-solid fa-panorama mr-1.5"></i>
            <span><?= sanitize(__('theme.profile.tab_anime_manga')) ?></span>
        </button>
        <button type="button"
                class="profile-cover-tab-btn cover-preset-tab-btn btn btn--sm <?= ($coverType !== 'image') ? 'btn--primary is-active' : 'btn--outline' ?>"
                data-cover-tab="gradients"
                role="tab"
                aria-selected="<?= ($coverType !== 'image') ? 'true' : 'false' ?>">
            <i class="fa-solid fa-palette mr-1.5"></i>
            <span><?= sanitize(__('theme.profile.tab_gradients')) ?></span>
        </button>
    </div>

    <div id="profile-cover-tab-anime-manga" class="profile-cover-tab-pane space-y-3 mb-6 <?= ($coverType === 'image') ? '' : 'hidden' ?>">
        <div class="preset-toolbar">
            <div class="preset-category-filter-group">
                <button type="button" class="profile-banner-filter-btn btn btn--xs btn--primary" data-category="all">
                    <?= sanitize(__('theme.profile.category_all')) ?>
                </button>
                <button type="button" class="profile-banner-filter-btn btn btn--xs btn--outline" data-category="anime">
                    <?= sanitize(__('theme.profile.category_anime')) ?>
                </button>
                <button type="button" class="profile-banner-filter-btn btn btn--xs btn--outline" data-category="manga">
                    <?= sanitize(__('theme.profile.category_manga')) ?>
                </button>
                <button type="button" class="profile-banner-filter-btn btn btn--xs btn--outline" data-category="manhwa">
                    <?= sanitize(__('theme.profile.category_manhwa')) ?>
                </button>
                <button type="button" class="profile-banner-filter-btn btn btn--xs btn--outline" data-category="donghua">
                    <?= sanitize(__('theme.profile.category_donghua')) ?>
                </button>
            </div>

            <div class="preset-search-wrap">
                <i class="fa-solid fa-magnifying-glass preset-search-icon"></i>
                <input type="text"
                       id="profile-banner-search"
                       class="input input--sm preset-search-input"
                       placeholder="<?= sanitize(__('theme.profile.search_banners')) ?>"
                       autocomplete="off" />
                <button type="button" id="profile-banner-search-clear" class="preset-search-clear hidden" aria-label="<?= sanitize(__('theme.profile.close')) ?>">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <div class="profile-banner-presets-grid grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 max-h-72 overflow-y-auto p-1" id="profile-banner-presets-container">
            <?php foreach ($bannerPresets as $slug => $item): ?>
                <?php $isActive = ($coverType === 'image' && $coverImage === 'preset:' . $slug); ?>
                <button type="button"
                        class="profile-banner-preset-btn group <?= $isActive ? 'border-primary is-active' : '' ?>"
                        data-category="<?= sanitize($item['category']) ?>"
                        data-preset-slug="<?= sanitize($slug) ?>"
                        data-title="<?= sanitize(mb_strtolower($item['title'], 'UTF-8')) ?>"
                        title="<?= sanitize($item['title']) ?>">
                    <img src="<?= sanitize($item['url']) ?>" alt="<?= sanitize($item['title']) ?>" loading="lazy" decoding="async" />
                    <div class="profile-banner-meta">
                        <span class="profile-banner-title"><?= sanitize($item['title']) ?></span>
                        <span class="profile-banner-badge"><?= sanitize($item['category']) ?></span>
                    </div>
                    <?php if ($isActive): ?>
                        <span class="profile-banner-check-badge"><i class="fa-solid fa-check"></i></span>
                    <?php endif; ?>
                </button>
            <?php endforeach; ?>
            <div id="profile-banner-empty" class="preset-empty-state hidden">
                <i class="fa-solid fa-magnifying-glass text-2xl mb-2 block opacity-40"></i>
                <span><?= sanitize(__('theme.profile.no_results')) ?></span>
            </div>
        </div>
    </div>

    <div id="profile-cover-tab-gradients" class="profile-cover-tab-pane mb-6 <?= ($coverType !== 'image') ? '' : 'hidden' ?>">
        <div class="gradient-picker-grid">
            <?php foreach ($coverPresets as $presetKey => $presetCss): ?>
                <?php $isActive = ($coverType === 'gradient' && $coverGradient === $presetKey); ?>
                <button type="button" class="gradient-picker-item <?= $isActive ? 'is-active' : '' ?>" data-gradient-key="<?= sanitize($presetKey) ?>" data-gradient-swatch="<?= sanitize($presetKey) ?>" title="<?= sanitize(ucwords(str_replace('_', ' ', $presetKey))) ?>">
                    <span class="gradient-check">
                        <i class="fa-solid fa-check text-xs"></i>
                    </span>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="profile-cover-upload-section pt-4 border-t border-subtle flex flex-wrap items-center justify-between gap-4">
        <?php if ($canUploadCover): ?>
            <div class="flex items-center gap-3">
                <label for="profile-cover-input" class="btn btn--outline btn--sm cursor-pointer">
                    <i class="fa-solid fa-cloud-arrow-up mr-1.5"></i>
                    <span><?= sanitize(__('theme.profile.upload_cover_image')) ?></span>
                    <input type="file" id="profile-cover-input" name="cover" accept="image/jpeg,image/png,image/webp,image/gif" class="sr-only" data-upload-url="<?= sanitize(route('api.v1.post.social.cover.upload')) ?>" />
                </label>
                <span class="text-xs text-muted"><?= sanitize(__('theme.profile.max_size_cover')) ?></span>
            </div>
        <?php else: ?>
            <div class="profile-permission-notice">
                <i class="fa-solid fa-circle-info text-primary"></i>
                <span><?= sanitize(__('permissions.profile.cover_upload_denied')) ?></span>
            </div>
        <?php endif; ?>

        <button type="button" class="btn btn--ghost btn--sm btn--danger-hover <?= ($coverType === 'image') ? '' : 'hidden' ?>" id="btn-remove-custom-cover">
            <i class="fa-regular fa-trash-can mr-1.5"></i>
            <span><?= sanitize(__('theme.profile.remove_cover')) ?></span>
        </button>
    </div>
</div>
