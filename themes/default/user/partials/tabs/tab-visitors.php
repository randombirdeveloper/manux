<?php

declare(strict_types=1);

$userVisitors = is_array($visitors ?? null) ? $visitors : ($userVisitors ?? []);
?>
<?php if (empty($userVisitors)): ?>
    <?= render_status_card([
        'variant' => 'purple',
        'icon' => 'fa-solid fa-eye',
        'title' => __('theme.profile.no_visitors'),
        'message' => __('theme.profile.no_visitors_desc'),
    ]) ?>
<?php else: ?>
    <div class="profile-user-grid">
        <?php foreach ($userVisitors as $visitor): ?>
            <?php
            $vId = (int)($visitor['id'] ?? 0);
            $vName = (string)($visitor['username'] ?? '');
            $vAvatar = (string)($visitor['avatar'] ?? '');
            $vTitle = (string)($visitor['custom_title'] ?? '');
            $vDate = (string)($visitor['visited_at'] ?? '');
            $vInitials = mb_strtoupper(mb_substr($vName !== '' ? $vName : 'U', 0, 2, 'UTF-8'), 'UTF-8');
            $vUrl = route('user.profile', ['username' => $vName, 'id' => (string)$vId]);
            ?>
            <a href="<?= sanitize($vUrl) ?>" class="profile-user-card">
                <div class="profile-user-card__avatar user-avatar-wrap relative overflow-hidden inline-flex items-center justify-center">
                    <div class="avatar-fallback absolute inset-0 flex items-center justify-center font-bold" data-avatar-fallback aria-hidden="true"><?= sanitize($vInitials) ?></div>
                    <?php if ($vAvatar !== ''): ?>
                        <img src="<?= sanitize($vAvatar) ?>" alt="<?= sanitize($vName) ?>" data-avatar-img class="user-avatar-img w-full h-full object-cover absolute inset-0 opacity-0 transition-opacity duration-200" loading="lazy" />
                    <?php endif; ?>
                </div>
                <div class="profile-user-card__info">
                    <span class="profile-user-card__name"><?= sanitize($vName) ?></span>
                    <?php if ($vTitle !== ''): ?>
                        <span class="profile-user-card__title"><?= sanitize($vTitle) ?></span>
                    <?php endif; ?>
                    <span class="profile-user-card__date text-xs text-muted">
                        <i class="fa-regular fa-clock mr-1"></i><?= sanitize(function_exists('format_localized_date') ? format_localized_date($vDate) : substr($vDate, 0, 10)) ?>
                    </span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
