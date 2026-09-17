<?php

declare(strict_types=1);

$token = (string)($token ?? '');
$email = (string)($email ?? '');
?>
<div class="auth-card">
    <div class="auth-card__header">
        <div class="auth-card__icon-badge auth-card__icon-badge--primary" aria-hidden="true">
            <i class="fa-solid fa-shield-check"></i>
        </div>
        <h1 class="auth-card__title"><?= sanitize((string)__('auth.verification_confirm_heading')) ?></h1>
        <p class="auth-card__subtitle"><?= sanitize((string)__('auth.verification_confirm_subtitle')) ?></p>
    </div>

    <div class="auth-card__body text-center">
        <?php if ($email !== ''): ?>
            <p class="auth-card__message">
                <?= sprintf(
                    sanitize((string)__('auth.verification_for_email')),
                    '<strong>' . sanitize($email) . '</strong>'
                ) ?>
            </p>
        <?php endif; ?>
        <p class="auth-field__hint mt-2">
            <?= sanitize((string)__('auth.verification_crawler_protection_hint')) ?>
        </p>
    </div>

    <form action="<?= sanitize(route('verification.confirm', ['token' => $token])) ?>" method="POST" class="auth-form mt-4">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= sanitize($token) ?>" />

        <button type="submit" class="auth-btn auth-btn--primary auth-btn--block" data-loading-text="<?= sanitize((string)__('auth.verifying')) ?>">
            <span class="auth-btn__spinner hidden" data-spinner aria-hidden="true"><i class="fa-solid fa-circle-notch fa-spin mr-1.5"></i></span>
            <i class="fa-solid fa-check-circle mr-1.5" aria-hidden="true"></i>
            <span data-submit-text><?= sanitize((string)__('auth.confirm_verification_button')) ?></span>
        </button>
    </form>

    <div class="auth-card__footer">
        <a href="<?= sanitize(route('forum.index')) ?>" class="auth-link">
            <i class="fa-solid fa-arrow-left mr-1" aria-hidden="true"></i>
            <?= sanitize((string)__('auth.back_to_forum')) ?>
        </a>
    </div>
</div>
