<?php

declare(strict_types=1);

$user = $user ?? null;
$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();
$username = (string)($user->username ?? '');
$avatar = (string)($user->avatar ?? '');
$avatarUrl = $avatar !== '' ? (\App\Core\UploadPathConfig::getAvatarUrl($avatar) ?? $avatar) : '';
$initials = mb_strtoupper(mb_substr($username !== '' ? $username : 'M', 0, 2, 'UTF-8'), 'UTF-8');

$coverType = (string)($user->cover_type ?? 'gradient');
$coverGradient = (string)($user->cover_gradient ?? 'sunset_blaze');
$coverImage = (string)($user->cover_image ?? '');
$coverUrl = (string)(\App\Core\UploadPathConfig::getCoverUrl($user->cover_image ?? null) ?? '');
$coverPresets = \App\Services\ProfileGradientPresets::all();
$currentGradientCss = \App\Services\ProfileGradientPresets::getCss($coverGradient);

$rbac = app(\App\Auth\RbacEngine::class);
$userRoleId = ($user !== null && $user->role_id !== null) ? (int)$user->role_id : null;
$canUploadAvatar = ($userRoleId !== null && $rbac->roleHasPermission($userRoleId, 'profile.upload_avatar'));
$canUploadCover = ($userRoleId !== null && $rbac->roleHasPermission($userRoleId, 'profile.upload_cover'));

$maleAvatars = \App\Domain\Enums\AvatarPreset::byGender('male');
$femaleAvatars = \App\Domain\Enums\AvatarPreset::byGender('female');
$otherAvatars = \App\Domain\Enums\AvatarPreset::byGender('other');
$bannerPresets = \App\Domain\Enums\BannerSplashPreset::allPresets();

$activePresetGender = 'male';
$activePresetAvatarName = '';
if (str_starts_with($avatar, 'preset:')) {
    $activeSlug = substr($avatar, 7);
    $allAvatars = array_merge($maleAvatars, $femaleAvatars, $otherAvatars);
    $activePresetAvatarName = (string)($allAvatars[$activeSlug]['name'] ?? '');
    if (isset($femaleAvatars[$activeSlug])) {
        $activePresetGender = 'female';
    } elseif (isset($otherAvatars[$activeSlug])) {
        $activePresetGender = 'other';
    }
}
?>
<div class="profile-content-wrap space-y-8" id="profile-appearance-settings">
    <div class="profile-content-header mb-4">
        <h1 class="text-2xl font-bold text-color mb-1"><?= sanitize(__('theme.profile_nav.appearance')) ?></h1>
        <p class="text-sm text-muted m-0"><?= sanitize(__('theme.profile_nav.manage_account')) ?></p>
    </div>

    <div class="card p-6 border rounded-xl space-y-6">
        <div>
            <h2 class="text-lg font-bold text-color mb-1"><?= sanitize(__('theme.profile.avatar_title')) ?></h2>
            <p class="text-xs text-muted mb-4"><?= sanitize(__('theme.profile.max_size_avatar')) ?></p>
        </div>

        <div class="flex flex-col sm:flex-row items-center gap-6">
            <div class="appearance-avatar-preview-wrap flex-shrink-0 flex items-center justify-center">
                <?php if ($avatarUrl !== ''): ?>
                    <img id="appearance-avatar-preview" src="<?= sanitize($avatarUrl) ?>" alt="<?= sanitize($username) ?>" class="appearance-avatar-preview-img" />
                <?php else: ?>
                    <div id="appearance-avatar-fallback" class="appearance-avatar-preview-fallback font-bold text-2xl"><?= sanitize($initials) ?></div>
                <?php endif; ?>
            </div>

            <div class="space-y-3 flex-1 w-full">
                <?php if ($canUploadAvatar): ?>
                    <form id="avatar-upload-form" action="<?= sanitize(route('api.v1.post.social.avatar.upload')) ?>" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
                        <input type="hidden" name="csrf_token" value="<?= sanitize($csrfToken) ?>" />
                        <label class="btn btn--outline btn--sm cursor-pointer">
                            <i class="fa-solid fa-upload mr-1.5"></i>
                            <span><?= sanitize(__('theme.profile.upload_avatar')) ?></span>
                            <input type="file" name="avatar" id="avatar-file-input" class="hidden" accept="image/jpeg,image/png,image/webp,image/gif" />
                        </label>

                        <?php if ($avatar !== ''): ?>
                            <button type="button"
                                    id="btn-remove-avatar"
                                    class="btn btn--danger btn--sm"
                                    data-endpoint="<?= sanitize(route('api.v1.delete.user.avatar')) ?>"
                                    data-method="DELETE"
                                    data-csrf="<?= sanitize($csrfToken) ?>"
                                    data-swal-confirm-yes="<?= sanitize(__('admin.common.confirm_yes')) ?>"
                                    data-swal-confirm-no="<?= sanitize(__('admin.common.confirm_no')) ?>"
                                    data-confirm="<?= sanitize(__('theme.profile.avatar_remove_confirm')) ?>">
                                <i class="fa-solid fa-trash-can mr-1.5"></i><?= sanitize(__('members.remove')) ?>
                            </button>
                        <?php endif; ?>
                    </form>
                <?php else: ?>
                    <div class="profile-permission-notice">
                        <i class="fa-solid fa-circle-info text-primary"></i>
                        <span><?= sanitize(__('permissions.profile.avatar_upload_denied')) ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="pt-4 border-t space-y-4">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <h3 class="text-sm font-semibold text-color flex items-center gap-2">
                    <i class="fa-solid fa-images text-primary"></i>
                    <span><?= sanitize(__('theme.profile.avatar_gallery')) ?></span>
                </h3>
                <span class="text-xs text-muted"><?= sanitize(__('theme.profile.preset_avatar_hint')) ?></span>
            </div>

            <div class="preset-toolbar">
                <div class="avatar-preset-tabs mb-0 border-b-0 pb-0" role="tablist">
                    <button type="button"
                            class="avatar-preset-tab-btn <?= $activePresetGender === 'male' ? 'is-active btn--primary' : 'btn--outline' ?>"
                            data-gender="male"
                            data-target="avatar-tab-male"
                            role="tab"
                            aria-selected="<?= $activePresetGender === 'male' ? 'true' : 'false' ?>">
                        <i class="fa-solid fa-mars mr-1"></i>
                        <span><?= sanitize(__('theme.profile.gender_male')) ?></span>
                        <span class="avatar-preset-tab-count">(<?= count($maleAvatars) ?>)</span>
                    </button>
                    <button type="button"
                            class="avatar-preset-tab-btn <?= $activePresetGender === 'female' ? 'is-active btn--primary' : 'btn--outline' ?>"
                            data-gender="female"
                            data-target="avatar-tab-female"
                            role="tab"
                            aria-selected="<?= $activePresetGender === 'female' ? 'true' : 'false' ?>">
                        <i class="fa-solid fa-venus mr-1"></i>
                        <span><?= sanitize(__('theme.profile.gender_female')) ?></span>
                        <span class="avatar-preset-tab-count">(<?= count($femaleAvatars) ?>)</span>
                    </button>
                    <button type="button"
                            class="avatar-preset-tab-btn <?= $activePresetGender === 'other' ? 'is-active btn--primary' : 'btn--outline' ?>"
                            data-gender="other"
                            data-target="avatar-tab-other"
                            role="tab"
                            aria-selected="<?= $activePresetGender === 'other' ? 'true' : 'false' ?>">
                        <i class="fa-solid fa-genderless mr-1"></i>
                        <span><?= sanitize(__('theme.profile.gender_other')) ?></span>
                        <span class="avatar-preset-tab-count">(<?= count($otherAvatars) ?>)</span>
                    </button>
                </div>

                <div class="preset-search-wrap">
                    <i class="fa-solid fa-magnifying-glass preset-search-icon"></i>
                    <input type="text"
                           id="appearance-avatar-search"
                           class="input input--sm preset-search-input"
                           placeholder="<?= sanitize(__('theme.profile.search_avatars')) ?>"
                           autocomplete="off" />
                    <button type="button" id="appearance-avatar-search-clear" class="preset-search-clear hidden" aria-label="<?= sanitize(__('theme.profile.close')) ?>">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>

            <div class="avatar-selected-indicator mb-3">
                <div class="flex items-center gap-1.5 min-w-0">
                    <i class="fa-solid fa-user-tag text-primary text-xs flex-shrink-0"></i>
                    <span class="text-xs text-muted flex-shrink-0"><?= sanitize(__('theme.profile.selected_character')) ?></span>
                    <span id="avatar-active-name" class="text-xs font-semibold text-color truncate"><?= sanitize($activePresetAvatarName !== '' ? $activePresetAvatarName : __('theme.profile.no_preset_selected')) ?></span>
                </div>
                <span class="text-[11px] text-muted flex-shrink-0 hidden sm:inline"><?= sanitize(__('theme.profile.click_to_select')) ?></span>
            </div>

            <div class="avatar-presets-grid" id="avatar-presets-container" tabindex="0" role="region" aria-label="<?= sanitize(__('theme.profile.avatar_gallery')) ?>">
                <?php foreach ($maleAvatars as $slug => $item): ?>
                    <?php $isActive = ($avatar === 'preset:' . $slug); ?>
                    <div class="avatar-preset-item <?= $activePresetGender === 'male' ? '' : 'hidden' ?>"
                         data-gender="male"
                         data-name="<?= sanitize(mb_strtolower($item['name'], 'UTF-8')) ?>"
                         data-slug="<?= sanitize($slug) ?>">
                        <button type="button"
                                class="avatar-preset-select-btn <?= $isActive ? 'is-active border-primary' : '' ?>"
                                data-preset-slug="<?= sanitize($slug) ?>"
                                data-preset-name="<?= sanitize($item['name']) ?>"
                                data-gender="male"
                                data-endpoint="<?= sanitize(route('api.v1.post.social.avatar.preset')) ?>"
                                data-csrf="<?= sanitize($csrfToken) ?>"
                                title="<?= sanitize($item['name']) ?>"
                                aria-label="<?= sanitize($item['name']) ?>">
                            <img src="<?= sanitize($item['url']) ?>" alt="<?= sanitize($item['name']) ?>" loading="lazy" decoding="async" data-no-data-saver="1" class="avatar-preset-img" />
                            <?php if ($isActive): ?>
                                <span class="avatar-preset-check-badge"><i class="fa-solid fa-check"></i></span>
                            <?php endif; ?>
                        </button>
                        <span class="avatar-preset-card-name"><?= sanitize($item['name']) ?></span>
                    </div>
                <?php endforeach; ?>

                <?php foreach ($femaleAvatars as $slug => $item): ?>
                    <?php $isActive = ($avatar === 'preset:' . $slug); ?>
                    <div class="avatar-preset-item <?= $activePresetGender === 'female' ? '' : 'hidden' ?>"
                         data-gender="female"
                         data-name="<?= sanitize(mb_strtolower($item['name'], 'UTF-8')) ?>"
                         data-slug="<?= sanitize($slug) ?>">
                        <button type="button"
                                class="avatar-preset-select-btn <?= $isActive ? 'is-active border-primary' : '' ?>"
                                data-preset-slug="<?= sanitize($slug) ?>"
                                data-preset-name="<?= sanitize($item['name']) ?>"
                                data-gender="female"
                                data-endpoint="<?= sanitize(route('api.v1.post.social.avatar.preset')) ?>"
                                data-csrf="<?= sanitize($csrfToken) ?>"
                                title="<?= sanitize($item['name']) ?>"
                                aria-label="<?= sanitize($item['name']) ?>">
                            <img src="<?= sanitize($item['url']) ?>" alt="<?= sanitize($item['name']) ?>" loading="lazy" decoding="async" data-no-data-saver="1" class="avatar-preset-img" />
                            <?php if ($isActive): ?>
                                <span class="avatar-preset-check-badge"><i class="fa-solid fa-check"></i></span>
                            <?php endif; ?>
                        </button>
                        <span class="avatar-preset-card-name"><?= sanitize($item['name']) ?></span>
                    </div>
                <?php endforeach; ?>

                <?php foreach ($otherAvatars as $slug => $item): ?>
                    <?php $isActive = ($avatar === 'preset:' . $slug); ?>
                    <div class="avatar-preset-item <?= $activePresetGender === 'other' ? '' : 'hidden' ?>"
                         data-gender="other"
                         data-name="<?= sanitize(mb_strtolower($item['name'], 'UTF-8')) ?>"
                         data-slug="<?= sanitize($slug) ?>">
                        <button type="button"
                                class="avatar-preset-select-btn <?= $isActive ? 'is-active border-primary' : '' ?>"
                                data-preset-slug="<?= sanitize($slug) ?>"
                                data-preset-name="<?= sanitize($item['name']) ?>"
                                data-gender="other"
                                data-endpoint="<?= sanitize(route('api.v1.post.social.avatar.preset')) ?>"
                                data-csrf="<?= sanitize($csrfToken) ?>"
                                title="<?= sanitize($item['name']) ?>"
                                aria-label="<?= sanitize($item['name']) ?>">
                            <img src="<?= sanitize($item['url']) ?>" alt="<?= sanitize($item['name']) ?>" loading="lazy" decoding="async" data-no-data-saver="1" class="avatar-preset-img" />
                            <?php if ($isActive): ?>
                                <span class="avatar-preset-check-badge"><i class="fa-solid fa-check"></i></span>
                            <?php endif; ?>
                        </button>
                        <span class="avatar-preset-card-name"><?= sanitize($item['name']) ?></span>
                    </div>
                <?php endforeach; ?>
                <div id="appearance-avatar-empty" class="preset-empty-state hidden">
                    <i class="fa-solid fa-magnifying-glass text-2xl mb-2 block opacity-40"></i>
                    <span><?= sanitize(__('theme.profile.no_results')) ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="card p-6 border rounded-xl space-y-6">
        <div>
            <h2 class="text-lg font-bold text-color mb-1"><?= sanitize(__('theme.profile.change_cover')) ?></h2>
            <p class="text-xs text-muted mb-4"><?= sanitize(__('theme.profile.max_size_cover')) ?></p>
        </div>

        <div class="space-y-4">
            <div id="cover-preview-box"
                 class="profile-cover w-full h-44 rounded-xl overflow-hidden relative flex items-center justify-center border"
                 data-gradient="<?= sanitize($coverGradient) ?>"
                 data-cover-type="<?= sanitize($coverType) ?>">
                <div class="profile-cover__img-wrap <?= ($coverType === 'image' && $coverUrl !== '') ? '' : 'hidden' ?>" id="appearance-cover-img-wrap">
                    <img src="<?= sanitize($coverUrl) ?>" alt="<?= sanitize($username) ?>" class="profile-cover__img" id="appearance-cover-img" />
                </div>
                <div class="profile-cover__overlay"></div>
                <div class="relative z-10 text-white font-bold text-sm bg-black/40 px-3 py-1.5 rounded-lg backdrop-blur-sm">
                    <?= sanitize(__('theme.profile.cover_gradient')) ?>
                </div>
            </div>

            <div class="border-b border-subtle pb-3">
                <div class="preset-main-tabs-group" role="tablist" aria-label="<?= sanitize(__('theme.profile.change_cover')) ?>">
                    <button type="button"
                            class="cover-preset-tab-btn btn btn--sm <?= ($coverType === 'image') ? 'btn--primary is-active' : 'btn--outline' ?>"
                            data-tab="anime-manga"
                            role="tab"
                            aria-selected="<?= ($coverType === 'image') ? 'true' : 'false' ?>">
                        <i class="fa-solid fa-panorama mr-1.5"></i>
                        <span><?= sanitize(__('theme.profile.tab_anime_manga')) ?></span>
                    </button>
                    <button type="button"
                            class="cover-preset-tab-btn btn btn--sm <?= ($coverType !== 'image') ? 'btn--primary is-active' : 'btn--outline' ?>"
                            data-tab="gradients"
                            role="tab"
                            aria-selected="<?= ($coverType !== 'image') ? 'true' : 'false' ?>">
                        <i class="fa-solid fa-palette mr-1.5"></i>
                        <span><?= sanitize(__('theme.profile.tab_gradients')) ?></span>
                    </button>
                </div>
            </div>

            <div id="cover-tab-pane-anime-manga" class="cover-tab-pane space-y-4 <?= ($coverType === 'image') ? '' : 'hidden' ?>">
                <div class="preset-toolbar">
                    <div class="preset-category-filter-group">
                        <button type="button" class="banner-filter-btn btn btn--xs btn--primary" data-category="all">
                            <?= sanitize(__('theme.profile.category_all')) ?>
                        </button>
                        <button type="button" class="banner-filter-btn btn btn--xs btn--outline" data-category="anime">
                            <?= sanitize(__('theme.profile.category_anime')) ?>
                        </button>
                        <button type="button" class="banner-filter-btn btn btn--xs btn--outline" data-category="manga">
                            <?= sanitize(__('theme.profile.category_manga')) ?>
                        </button>
                        <button type="button" class="banner-filter-btn btn btn--xs btn--outline" data-category="manhwa">
                            <?= sanitize(__('theme.profile.category_manhwa')) ?>
                        </button>
                        <button type="button" class="banner-filter-btn btn btn--xs btn--outline" data-category="donghua">
                            <?= sanitize(__('theme.profile.category_donghua')) ?>
                        </button>
                    </div>

                    <div class="preset-search-wrap">
                        <i class="fa-solid fa-magnifying-glass preset-search-icon"></i>
                        <input type="text"
                               id="appearance-banner-search"
                               class="input input--sm preset-search-input"
                               placeholder="<?= sanitize(__('theme.profile.search_banners')) ?>"
                               autocomplete="off" />
                        <button type="button" id="appearance-banner-search-clear" class="preset-search-clear hidden" aria-label="<?= sanitize(__('theme.profile.close')) ?>">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 max-h-72 overflow-y-auto p-1" id="banner-presets-container">
                    <?php foreach ($bannerPresets as $slug => $item): ?>
                        <?php $isActive = ($coverType === 'image' && $coverImage === 'preset:' . $slug); ?>
                        <button type="button"
                                class="banner-preset-select-btn group <?= $isActive ? 'border-primary is-active' : '' ?>"
                                data-category="<?= sanitize($item['category']) ?>"
                                data-preset-slug="<?= sanitize($slug) ?>"
                                data-title="<?= sanitize(mb_strtolower($item['title'], 'UTF-8')) ?>"
                                data-endpoint="<?= sanitize(route('api.v1.post.social.cover.preset')) ?>"
                                data-csrf="<?= sanitize($csrfToken) ?>"
                                title="<?= sanitize($item['title']) ?>">
                            <img src="<?= sanitize($item['url']) ?>" alt="<?= sanitize($item['title']) ?>" loading="lazy" decoding="async" />
                            <div class="banner-preset-meta">
                                <span class="banner-preset-title"><?= sanitize($item['title']) ?></span>
                                <span class="banner-preset-badge"><?= sanitize($item['category']) ?></span>
                            </div>
                            <?php if ($isActive): ?>
                                <span class="avatar-preset-check-badge"><i class="fa-solid fa-check"></i></span>
                            <?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                    <div id="appearance-banner-empty" class="preset-empty-state hidden">
                        <i class="fa-solid fa-magnifying-glass text-2xl mb-2 block opacity-40"></i>
                        <span><?= sanitize(__('theme.profile.no_results')) ?></span>
                    </div>
                </div>
            </div>

            <div id="cover-tab-pane-gradients" class="cover-tab-pane space-y-3 <?= ($coverType !== 'image') ? '' : 'hidden' ?>">
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-3">
                    <?php foreach ($coverPresets as $key => $preset): ?>
                        <?php $isActive = ($coverType === 'gradient' && $coverGradient === $key); ?>
                        <button type="button"
                                class="cover-gradient-preset-btn h-12 rounded-lg relative overflow-hidden border-2 transition <?= $isActive ? 'border-primary shadow-lg scale-105' : 'border-transparent hover:border-muted' ?>"
                                data-gradient-swatch="<?= sanitize($key) ?>"
                                data-preset-key="<?= sanitize($key) ?>"
                                data-endpoint="<?= sanitize(route('api.v1.put.social.cover')) ?>"
                                data-method="PUT"
                                data-csrf="<?= sanitize($csrfToken) ?>"
                                title="<?= sanitize($preset['name']) ?>">
                            <?php if ($isActive): ?>
                                <span class="absolute top-1 right-1 w-2.5 h-2.5 rounded-full bg-primary ring-2 ring-white"></span>
                            <?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="pt-4 border-t flex flex-wrap items-center justify-between gap-4">
                <?php if ($canUploadCover): ?>
                    <form id="cover-upload-form" action="<?= sanitize(route('api.v1.post.social.cover.upload')) ?>" method="POST" enctype="multipart/form-data" class="flex items-center gap-3">
                        <input type="hidden" name="csrf_token" value="<?= sanitize($csrfToken) ?>" />
                        <label class="btn btn--outline btn--sm cursor-pointer">
                            <i class="fa-solid fa-cloud-arrow-up mr-1.5"></i>
                            <span><?= sanitize(__('theme.profile.upload_cover_image')) ?></span>
                            <input type="file" name="cover" id="cover-file-input" class="hidden" accept="image/jpeg,image/png,image/webp,image/gif" />
                        </label>
                    </form>
                <?php else: ?>
                    <div class="profile-permission-notice">
                        <i class="fa-solid fa-circle-info text-primary"></i>
                        <span><?= sanitize(__('permissions.profile.cover_upload_denied')) ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($coverType === 'image' && $coverImage !== ''): ?>
                    <button type="button"
                            id="btn-remove-cover"
                            class="btn btn--danger btn--sm"
                            data-endpoint="<?= sanitize(route('api.v1.delete.user.cover')) ?>"
                            data-method="DELETE"
                            data-csrf="<?= sanitize($csrfToken) ?>"
                            data-swal-confirm-yes="<?= sanitize(__('admin.common.confirm_yes')) ?>"
                            data-swal-confirm-no="<?= sanitize(__('admin.common.confirm_no')) ?>"
                            data-confirm="<?= sanitize(__('theme.profile.remove_cover')) ?>">
                        <i class="fa-solid fa-trash-can mr-1.5"></i><?= sanitize(__('theme.profile.remove_cover')) ?>
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php load_partial('profile/optimization-settings', get_defined_vars()); ?>
</div>
