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
            <div class="relative w-24 h-24 rounded-full overflow-hidden border-2 border-primary/30 flex-shrink-0 bg-base-300 flex items-center justify-center text-xl font-bold text-muted">
                <?php if ($avatarUrl !== ''): ?>
                    <img id="appearance-avatar-preview" src="<?= sanitize($avatarUrl) ?>" alt="<?= sanitize($username) ?>" class="w-full h-full object-cover" />
                <?php else: ?>
                    <div id="appearance-avatar-fallback" class="w-full h-full flex items-center justify-center bg-primary/10 text-primary font-bold text-2xl"><?= sanitize($initials) ?></div>
                <?php endif; ?>
            </div>

            <div class="space-y-3 flex-1 w-full">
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
                                data-confirm="<?= sanitize(__('theme.profile.avatar_removed')) ?>">
                            <i class="fa-solid fa-trash-can mr-1.5"></i><?= sanitize(__('members.remove')) ?>
                        </button>
                    <?php endif; ?>
                </form>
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
                 class="profile-cover w-full h-40 rounded-xl overflow-hidden relative flex items-center justify-center border"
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

            <div class="space-y-3">
                <h3 class="text-sm font-semibold text-color"><?= sanitize(__('theme.profile.choose_gradient')) ?></h3>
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
                <form id="cover-upload-form" action="<?= sanitize(route('api.v1.post.social.cover.upload')) ?>" method="POST" enctype="multipart/form-data" class="flex items-center gap-3">
                    <input type="hidden" name="csrf_token" value="<?= sanitize($csrfToken) ?>" />
                    <label class="btn btn--outline btn--sm cursor-pointer">
                        <i class="fa-solid fa-cloud-arrow-up mr-1.5"></i>
                        <span><?= sanitize(__('theme.profile.upload_cover_image')) ?></span>
                        <input type="file" name="cover" id="cover-file-input" class="hidden" accept="image/jpeg,image/png,image/webp,image/gif" />
                    </label>
                </form>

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
</div>
