<?php

declare(strict_types=1);

use App\View\AvatarIdentityResolver;

$uName = (string)($username ?? ($user->username ?? ($user['username'] ?? '')));
$uId = (int)($userId ?? ($user->id ?? ($user['id'] ?? 0)));
$initials = AvatarIdentityResolver::resolveInitials($uName);
$paletteIndex = AvatarIdentityResolver::resolvePaletteIndex($uName, $uId > 0 ? $uId : null);
$size = (int)($size ?? 40);
$shape = (string)($shape ?? 'square');
$extraClass = (string)($class ?? '');
$rawAvatar = (string)($avatarUrl ?? ($user->avatar ?? ($user['avatar'] ?? ($user->avatar_url ?? ($user['avatar_url'] ?? '')))));
$resolvedUrl = '';
if ($rawAvatar !== '' && $rawAvatar !== '/assets/avatars/default.png') {
    $resolvedUrl = class_exists(\App\Core\UploadPathConfig::class)
        ? (\App\Core\UploadPathConfig::getAvatarUrl($rawAvatar) ?: $rawAvatar)
        : $rawAvatar;
}

$shapeClass = $shape === 'circle' ? 'user-avatar-wrap--circle' : 'user-avatar-wrap--square';
$sizeClass = match ($size) {
    20 => 'w-5 h-5 min-w-5 min-h-5 text-xs',
    24 => 'w-6 h-6 min-w-6 min-h-6 text-xs',
    28 => 'w-7 h-7 min-w-7 min-h-7 text-xs',
    32 => 'w-8 h-8 min-w-8 min-h-8 text-xs',
    36 => 'w-9 h-9 min-w-9 min-h-9 text-xs',
    44 => 'w-11 h-11 min-w-11 min-h-11 text-sm',
    48 => 'w-12 h-12 min-w-12 min-h-12 text-base',
    56 => 'w-14 h-14 min-w-14 min-h-14 text-base',
    64 => 'w-16 h-16 min-w-16 min-h-16 text-lg',
    72 => 'w-18 h-18 min-w-18 min-h-18 text-xl',
    80 => 'w-20 h-20 min-w-20 min-h-20 text-2xl',
    96 => 'w-24 h-24 min-w-24 min-h-24 text-3xl',
    112 => 'w-28 h-28 min-w-28 min-h-28 text-4xl',
    default => 'w-10 h-10 min-w-10 min-h-10 text-sm',
};
?>
<div class="user-avatar-wrap relative overflow-hidden inline-flex items-center justify-center select-none flex-shrink-0 <?= sanitize($shapeClass) ?> <?= sanitize($sizeClass) ?> <?= sanitize($extraClass) ?>"
     data-user-avatar
     data-avatar-size="<?= $size ?>">
    <div class="user-avatar-fallback avatar-fallback avatar-fallback--palette-<?= $paletteIndex ?> absolute inset-0 flex items-center justify-center font-bold"
         data-avatar-fallback
         aria-hidden="true"><?= sanitize($initials) ?></div>
    <?php if ($resolvedUrl !== ''): ?>
        <img src="<?= sanitize($resolvedUrl) ?>"
             alt="<?= sanitize((string)($alt ?? $uName)) ?>"
             width="<?= $size ?>"
             height="<?= $size ?>"
             loading="<?= sanitize((string)($loading ?? 'eager')) ?>"
             decoding="async"
             class="user-avatar-img w-full h-full object-cover absolute inset-0 opacity-0 transition-opacity duration-200"
             data-avatar-img />
    <?php endif; ?>
</div>
