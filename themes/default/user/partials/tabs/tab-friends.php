<?php

declare(strict_types=1);

$canViewFriends = (bool)($canViewFriends ?? true);
$userFriends = is_array($friends ?? null) ? $friends : ($userFriends ?? []);
?>
<?php if (!$canViewFriends): ?>
    <?= render_status_card([
        'variant' => 'purple',
        'icon' => 'fa-solid fa-lock',
        'title' => __('theme.profile.friends_hidden'),
        'message' => __('theme.profile.friends_hidden_desc'),
    ]) ?>
<?php elseif (empty($userFriends)): ?>
    <?= render_status_card([
        'variant' => 'purple',
        'icon' => 'fa-solid fa-user-group',
        'title' => __('theme.profile.no_friends'),
        'message' => __('theme.profile.no_friends_desc'),
    ]) ?>
<?php else: ?>
    <div class="profile-user-grid">
        <?php foreach ($userFriends as $friend): ?>
            <?php
            $frId = (int)($friend['id'] ?? 0);
            $frName = (string)($friend['username'] ?? '');
            $frAvatarRaw = (string)($friend['avatar'] ?? '');
            $frAvatar = \App\Core\UploadPathConfig::getAvatarUrl($frAvatarRaw);
            $frTitle = (string)($friend['custom_title'] ?? '');
            $frRep = (int)($friend['reputation'] ?? 0);
            $frInitials = mb_strtoupper(mb_substr($frName !== '' ? $frName : 'U', 0, 2, 'UTF-8'), 'UTF-8');
            $frUrl = route('user.profile', ['username' => $frName, 'id' => (string)$frId]);
            ?>
            <a href="<?= sanitize($frUrl) ?>" class="profile-user-card">
                <div class="profile-user-card__avatar user-avatar-wrap relative overflow-hidden inline-flex items-center justify-center">
                    <div class="avatar-fallback absolute inset-0 flex items-center justify-center font-bold" data-avatar-fallback aria-hidden="true"><?= sanitize($frInitials) ?></div>
                    <?php if ($frAvatar !== ''): ?>
                        <img src="<?= sanitize($frAvatar) ?>" alt="<?= sanitize($frName) ?>" data-avatar-img class="user-avatar-img w-full h-full object-cover absolute inset-0 opacity-0 transition-opacity duration-200" loading="eager" decoding="async" />
                    <?php endif; ?>
                </div>
                <div class="profile-user-card__info">
                    <span class="profile-user-card__name"><?= sanitize($frName) ?></span>
                    <?php if ($frTitle !== ''): ?>
                        <span class="profile-user-card__title"><?= sanitize($frTitle) ?></span>
                    <?php endif; ?>
                    <span class="profile-user-card__rep">
                        <i class="fa-solid fa-award mr-1"></i><?= number_format($frRep) ?>
                    </span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
