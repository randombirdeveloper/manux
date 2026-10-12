<?php

declare(strict_types=1);

$email = (string)($email ?? '');
$error = isset($error) && $error !== '' ? (string)$error : null;
$success = isset($success) && $success !== '' ? (string)$success : null;
$cooldown = (int)($cooldown ?? 0);
?>
<div class="auth-card">
    <div class="auth-card__header">
        <div class="auth-card__icon-badge auth-card__icon-badge--info" aria-hidden="true">
            <i class="fa-solid fa-key"></i>
        </div>
        <h1 class="auth-card__title"><?= sanitize((string)__('auth.forgot_password_title')) ?></h1>
        <p class="auth-card__subtitle"><?= sanitize((string)__('auth.forgot_password_subtitle')) ?></p>
    </div>

    <?php if ($success !== null): ?>
        <div class="auth-alert auth-alert--success" role="status">
            <i class="fa-solid fa-circle-check auth-alert__icon" aria-hidden="true"></i>
            <div class="auth-alert__content">
                <span><?= sanitize($success) ?></span>
                <div class="auth-alert__subtext">
                    <?= sanitize((string)__('auth.forgot_password_check_spam')) ?>
                </div>
            </div>
        </div>

        <?php if ($cooldown > 0): ?>
            <div class="auth-cooldown-notice" data-countdown-container data-countdown-seconds="<?= $cooldown ?>" data-ready-container="resend-ready-area">
                <i class="fa-solid fa-clock mr-1.5" aria-hidden="true"></i>
                <span><?= sanitize((string)__('auth.resend_cooldown_text')) ?>: </span>
                <strong data-countdown-timer><?= $cooldown ?></strong><span><?= sanitize((string)__('auth.seconds_short')) ?></span>
            </div>
        <?php endif; ?>

        <div id="resend-ready-area" class="<?= $cooldown > 0 ? 'hidden' : '' ?> mt-4 text-center">
            <form action="<?= sanitize(route('password.email')) ?>" method="POST" class="auth-form">
                <?= csrf_field() ?>
                <input type="hidden" name="email" value="<?= sanitize($email) ?>" />
                <button type="submit" class="auth-btn auth-btn--secondary auth-btn--block" data-resend-button>
                    <i class="fa-solid fa-rotate-right mr-1.5" aria-hidden="true"></i>
                    <?= sanitize((string)__('auth.resend_password_reset_email')) ?>
                </button>
            </form>
        </div>

        <div class="auth-actions auth-actions--stacked mt-6">
            <a href="<?= sanitize(route('password.request')) ?>" class="auth-link text-center">
                <i class="fa-solid fa-envelope mr-1" aria-hidden="true"></i>
                <?= sanitize((string)__('auth.change_email_address')) ?>
            </a>
            <a href="<?= sanitize(route('login')) ?>" class="auth-btn auth-btn--secondary auth-btn--block mt-2">
                <i class="fa-solid fa-arrow-left mr-1.5" aria-hidden="true"></i>
                <?= sanitize((string)__('auth.back_to_login')) ?>
            </a>
        </div>
    <?php else: ?>
        <?php if ($error !== null): ?>
            <div class="auth-alert auth-alert--error" role="alert">
                <i class="fa-solid fa-circle-exclamation auth-alert__icon" aria-hidden="true"></i>
                <div class="auth-alert__content">
                    <span><?= sanitize($error) ?></span>
                </div>
            </div>
        <?php endif; ?>

        <form action="<?= sanitize(route('password.email')) ?>" method="POST" class="auth-form" novalidate>
            <?= csrf_field() ?>

            <div class="auth-field <?= $error !== null ? 'auth-field--error' : '' ?>">
                <label for="reset-email" class="auth-field__label">
                    <?= sanitize((string)__('auth.email')) ?>
                    <span class="auth-field__required required-tooltip" aria-hidden="true" data-tooltip="<?= sanitize((string)__('errors.required_field')) ?>">*</span>
                </label>
                <div class="auth-field__control">
                    <i class="fa-solid fa-envelope auth-field__icon" aria-hidden="true"></i>
                    <input type="email"
                           id="reset-email"
                           name="email"
                           value="<?= sanitize($email) ?>"
                           required
                           autofocus
                           autocomplete="email"
                           placeholder="<?= sanitize((string)__('auth.email_placeholder')) ?>"
                           class="auth-input <?= $error !== null ? 'auth-input--invalid' : '' ?>"
                           <?= $error !== null ? 'aria-invalid="true"' : '' ?> />
                </div>
                <div class="auth-field__hint">
                    <?= sanitize((string)__('auth.forgot_password_hint')) ?>
                </div>
            </div>

            <button type="submit" class="auth-btn auth-btn--primary auth-btn--block" data-loading-text="<?= sanitize((string)__('auth.sending_reset_link')) ?>">
                <span class="auth-btn__spinner hidden" data-spinner aria-hidden="true"><i class="fa-solid fa-circle-notch fa-spin mr-1.5"></i></span>
                <span data-submit-text><?= sanitize((string)__('auth.send_reset_link_button')) ?></span>
                <i class="fa-solid fa-paper-plane ml-1.5" aria-hidden="true"></i>
            </button>
        </form>

        <div class="auth-card__footer">
            <a href="<?= sanitize(route('login')) ?>" class="auth-link">
                <i class="fa-solid fa-arrow-left mr-1" aria-hidden="true"></i>
                <?= sanitize((string)__('auth.back_to_login')) ?>
            </a>
        </div>
    <?php endif; ?>
</div>
