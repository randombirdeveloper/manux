<?php

declare(strict_types=1);

$uName = (string)($username ?? ($user->username ?? ($user['username'] ?? '')));
$clean = trim($uName);
if ($clean === '') {
    $initials = 'U';
} else {
    $clean = str_replace(['i', 'ı', 'ç', 'ğ', 'ö', 'ş', 'ü'], ['İ', 'I', 'Ç', 'Ğ', 'Ö', 'Ş', 'Ü'], $clean);
    $clean = mb_strtoupper($clean, 'UTF-8');
    $words = preg_split('/\s+/u', $clean);
    if ($words === false || count($words) === 0 || empty($words[0])) {
        $initials = 'U';
    } elseif (count($words) === 1) {
        $initials = mb_substr($words[0], 0, min(2, mb_strlen($words[0], 'UTF-8')), 'UTF-8');
    } else {
        $initials = mb_substr($words[0], 0, 1, 'UTF-8') . mb_substr(end($words), 0, 1, 'UTF-8');
    }
}

$paletteIndex = (abs(crc32($clean)) % 8) + 1;
$size = (int)($size ?? 40);
$extraClass = (string)($class ?? '');
$rawAvatar = (string)($avatarUrl ?? ($user->avatar ?? ($user['avatar'] ?? ($user->avatar_url ?? ($user['avatar_url'] ?? '')))));
$resolvedUrl = '';
if ($rawAvatar !== '' && $rawAvatar !== '/assets/avatars/default.png') {
    $resolvedUrl = class_exists(\App\Core\UploadPathConfig::class)
        ? (\App\Core\UploadPathConfig::getAvatarUrl($rawAvatar) ?: $rawAvatar)
        : $rawAvatar;
$sizeClass = match ($size) {
    20 => 'w-5 h-5 min-w-5 min-h-5 text-xs',
    24 => 'w-6 h-6 min-w-6 min-h-6 text-xs',
    28 => 'w-7 h-7 min-w-7 min-h-7 text-xs',
    32 => 'w-8 h-8 min-w-8 min-h-8 text-xs',
    36 => 'w-9 h-9 min-w-9 min-h-9 text-xs',
    44 => 'w-11 h-11 min-w-11 min-h-11',
    48 => 'w-12 h-12 min-w-12 min-h-12',
    56 => 'w-14 h-14 min-w-14 min-h-14',
    64 => 'w-16 h-16 min-w-16 min-h-16 text-lg',
    72 => 'w-18 h-18 min-w-18 min-h-18 text-xl',
    80 => 'w-20 h-20 min-w-20 min-h-20 text-2xl',
    96 => 'w-24 h-24 min-w-24 min-h-24 text-3xl',
    default => 'w-10 h-10 min-w-10 min-h-10',
};
?>
<div class="user-avatar-wrap relative overflow-hidden inline-flex items-center justify-center select-none <?= sanitize($sizeClass) ?> <?= sanitize($extraClass) ?>"
     data-user-avatar>
    <div class="user-avatar-fallback avatar-fallback avatar-fallback--palette-<?= $paletteIndex ?> absolute inset-0 flex items-center justify-center font-bold"
         data-avatar-fallback
         aria-hidden="true"><?= sanitize($initials) ?></div>
    <?php if ($resolvedUrl !== ''): ?>
        <img src="<?= sanitize($resolvedUrl) ?>"
             alt="<?= sanitize((string)($alt ?? $uName)) ?>"
             width="<?= $size ?>"
             height="<?= $size ?>"
             loading="<?= sanitize((string)($loading ?? 'lazy')) ?>"
             decoding="async"
             class="user-avatar-img w-full h-full object-cover absolute inset-0 opacity-0 transition-opacity duration-200"
             data-avatar-img />
    <?php endif; ?>
</div>
