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

    <?php
    load_partial('settings/appearance-avatar-card', [
        'user' => $user,
        'csrfToken' => $csrfToken,
        'username' => $username,
        'avatar' => $avatar,
        'avatarUrl' => $avatarUrl,
        'initials' => $initials,
        'canUploadAvatar' => $canUploadAvatar,
        'maleAvatars' => $maleAvatars,
        'femaleAvatars' => $femaleAvatars,
        'otherAvatars' => $otherAvatars,
        'activePresetGender' => $activePresetGender,
        'activePresetAvatarName' => $activePresetAvatarName,
    ]);
    ?>

    <?php
    load_partial('settings/appearance-cover-card', [
        'user' => $user,
        'csrfToken' => $csrfToken,
        'username' => $username,
        'coverType' => $coverType,
        'coverGradient' => $coverGradient,
        'coverImage' => $coverImage,
        'coverUrl' => $coverUrl,
        'coverPresets' => $coverPresets,
        'canUploadCover' => $canUploadCover,
        'bannerPresets' => $bannerPresets,
    ]);
    ?>

    <?php load_partial('profile/optimization-settings', get_defined_vars()); ?>
</div>
