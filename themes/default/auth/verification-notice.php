<?php

declare(strict_types=1);

$email = (string)($email ?? '');
$userId = (int)($userId ?? 0);
$cooldown = (int)($cooldown ?? 0);
$success = isset($success) && $success !== '' ? (string)$success : null;
$error = isset($error) && $error !== '' ? (string)$error : null;

$maskedEmail = $email;
if (str_contains($email, '@')) {
    [$name, $domain] = explode('@', $email, 2);
    $len = mb_strlen($name, 'UTF-8');
    if ($len > 2) {
        $maskedEmail = mb_substr($name, 0, 2, 'UTF-8') . str_repeat('*', max(1, $len - 2)) . '@' . $domain;
    }
}
?>
<div class="auth-card">
    <div class="auth-card__header">
        <div class="auth-card__icon-badge auth-card__icon-badge--info" aria-hidden="true">
            <i class="fa-solid fa-envelope-circle-check"></i>
        </div>
        <h1 class="auth-card__title"><?= sanitize((string)__('auth.verification_notice_heading')) ?></h1>
        <p class="auth-card__subtitle"><?= sanitize((string)__('auth.verification_notice_subtitle')) ?></p>
    </div>

    <?php if ($success !== null): ?>
        <div class="auth-alert auth-alert--success" role="status">
            <i class="fa-solid fa-circle-check auth-alert__icon" aria-hidden="true"></i>
            <div class="auth-alert__content">
                <span><?= sanitize($success) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($error !== null): ?>
        <div class="auth-alert auth-alert--error" role="alert">
            <i class="fa-solid fa-circle-exclamation auth-alert__icon" aria-hidden="true"></i>
            <div class="auth-alert__content">
                <span><?= sanitize($error) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <div class="auth-card__body text-center">
        <p class="auth-card__message">
            <?= sprintf(
                sanitize((string)__('auth.verification_email_sent_to')),
                '<strong>' . sanitize($maskedEmail) . '</strong>'
            ) ?>
        </p>
        <p class="auth-field__hint mt-2">
            <?= sanitize((string)__('auth.verification_link_validity_hint')) ?>
        </p>
    </div>

    <?php if ($cooldown > 0): ?>
        <div class="auth-cooldown-notice" data-countdown-container data-countdown-seconds="<?= $cooldown ?>" data-ready-container="verification-resend-area">
            <i class="fa-solid fa-clock mr-1.5" aria-hidden="true"></i>
            <span><?= sanitize((string)__('auth.resend_cooldown_text')) ?>: </span>
            <strong data-countdown-timer><?= $cooldown ?></strong><span><?= sanitize((string)__('auth.seconds_short')) ?></span>
        </div>
    <?php endif; ?>

    <div id="verification-resend-area" class="<?= $cooldown > 0 ? 'hidden' : '' ?> mt-4">
        <form action="<?= sanitize(route('verification.resend')) ?>" method="POST" class="auth-form">
            <?= csrf_field() ?>
            <button type="submit" class="auth-btn auth-btn--secondary auth-btn--block" data-resend-button data-loading-text="<?= sanitize((string)__('auth.resending')) ?>">
                <span class="auth-btn__spinner hidden" data-spinner aria-hidden="true"><i class="fa-solid fa-circle-notch fa-spin mr-1.5"></i></span>
                <i class="fa-solid fa-rotate-right mr-1.5" aria-hidden="true"></i>
                <span data-submit-text><?= sanitize((string)__('auth.resend_verification_email')) ?></span>
            </button>
        </form>
    </div>

    <div class="auth-card__footer">
        <a href="<?= sanitize(route('login')) ?>" class="auth-link">
            <i class="fa-solid fa-arrow-left mr-1" aria-hidden="true"></i>
            <?= sanitize((string)__('auth.back_to_login')) ?>
        </a>
    </div>
</div>
