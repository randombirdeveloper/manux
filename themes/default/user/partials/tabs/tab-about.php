<?php

declare(strict_types=1);

$user = $user ?? null;
$uSignature = (string)($uSignature ?? ($user->signature ?? ''));
$birthdayFormatted = (string)($birthdayFormatted ?? '');
?>
<?php if ($birthdayFormatted === '' && $uSignature === ''): ?>
    <?= render_status_card([
        'variant' => 'neutral',
        'icon' => 'fa-solid fa-address-card',
        'title' => __('theme.profile.about'),
        'message' => __('theme.profile.about_empty'),
    ]) ?>
<?php else: ?>
    <div class="profile-about-card">
        <?php if ($birthdayFormatted !== ''): ?>
            <div class="profile-about-field">
                <span class="profile-about-label">
                    <i class="fa-solid fa-cake-candles text-primary"></i>
                    <span><?= sanitize(__('theme.profile.birthday')) ?></span>
                </span>
                <span class="profile-about-value"><?= sanitize($birthdayFormatted) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($uSignature !== ''): ?>
            <div class="profile-about-signature-wrap">
                <span class="profile-about-label">
                    <i class="fa-solid fa-signature text-primary"></i>
                    <span><?= sanitize(__('theme.postbit.signature')) ?></span>
                </span>
                <div class="profile-about-signature">
                    <?= nl2br(sanitize($uSignature)) ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
