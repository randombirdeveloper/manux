<?php

declare(strict_types=1);

$userFollowers = is_array($followers ?? null) ? $followers : ($userFollowers ?? []);
?>
<?php if (empty($userFollowers)): ?>
    <?= render_status_card([
        'variant' => 'purple',
        'icon' => 'fa-solid fa-users',
        'title' => __('theme.profile.no_followers'),
        'message' => __('theme.profile.no_followers_desc'),
    ]) ?>
<?php else: ?>
    <div class="profile-user-grid">
        <?php foreach ($userFollowers as $follower): ?>
            <?php
            $fId = (int)($follower['id'] ?? 0);
            $fName = (string)($follower['username'] ?? '');
            $fAvatarRaw = (string)($follower['avatar'] ?? '');
            $fAvatar = \App\Core\UploadPathConfig::getAvatarUrl($fAvatarRaw);
            $fTitle = (string)($follower['custom_title'] ?? '');
            $fRep = (int)($follower['reputation'] ?? 0);
            $fInitials = mb_strtoupper(mb_substr($fName !== '' ? $fName : 'U', 0, 2, 'UTF-8'), 'UTF-8');
            $fUrl = route('user.profile', ['username' => $fName, 'id' => (string)$fId]);
            ?>
            <a href="<?= sanitize($fUrl) ?>" class="profile-user-card">
                <div class="profile-user-card__avatar user-avatar-wrap relative overflow-hidden inline-flex items-center justify-center">
                    <div class="avatar-fallback absolute inset-0 flex items-center justify-center font-bold" data-avatar-fallback aria-hidden="true"><?= sanitize($fInitials) ?></div>
                    <?php if ($fAvatar !== ''): ?>
                        <img src="<?= sanitize($fAvatar) ?>" alt="<?= sanitize($fName) ?>" data-avatar-img class="user-avatar-img w-full h-full object-cover absolute inset-0 opacity-0 transition-opacity duration-200" loading="eager" decoding="async" />
                    <?php endif; ?>
                </div>
                <div class="profile-user-card__info">
                    <span class="profile-user-card__name"><?= sanitize($fName) ?></span>
                    <?php if ($fTitle !== ''): ?>
                        <span class="profile-user-card__title"><?= sanitize($fTitle) ?></span>
                    <?php endif; ?>
                    <span class="profile-user-card__rep">
                        <i class="fa-solid fa-award mr-1"></i><?= number_format($fRep) ?>
                    </span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
