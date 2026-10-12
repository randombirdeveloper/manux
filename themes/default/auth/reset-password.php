<?php

declare(strict_types=1);

$token = (string)($token ?? '');
$error = isset($error) && $error !== '' ? (string)$error : null;
$invalidToken = !empty($invalidToken);
?>
<div class="auth-card">
    <div class="auth-card__header">
        <div class="auth-card__icon-badge auth-card__icon-badge--info" aria-hidden="true">
            <i class="fa-solid fa-lock-open"></i>
        </div>
        <h1 class="auth-card__title"><?= sanitize((string)__('auth.reset_password_heading')) ?></h1>
        <p class="auth-card__subtitle"><?= sanitize((string)__('auth.reset_password_subtitle')) ?></p>
    </div>

    <?php if ($invalidToken): ?>
        <div class="auth-alert auth-alert--error" role="alert">
            <i class="fa-solid fa-circle-exclamation auth-alert__icon" aria-hidden="true"></i>
            <div class="auth-alert__content">
                <span><?= sanitize((string)__('auth.invalid_reset_token')) ?></span>
            </div>
        </div>

        <div class="auth-actions auth-actions--stacked mt-6">
            <a href="<?= sanitize(route('password.request')) ?>" class="auth-btn auth-btn--primary auth-btn--block">
                <i class="fa-solid fa-rotate-right mr-1.5" aria-hidden="true"></i>
                <?= sanitize((string)__('auth.request_new_reset_link')) ?>
            </a>
            <a href="<?= sanitize(route('login')) ?>" class="auth-btn auth-btn--secondary auth-btn--block">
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

        <form action="<?= sanitize(route('password.update')) ?>" method="POST" class="auth-form" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= sanitize($token) ?>" />

            <div class="auth-field <?= $error !== null ? 'auth-field--error' : '' ?>">
                <label for="new-password" class="auth-field__label">
                    <?= sanitize((string)__('auth.new_password')) ?>
                    <span class="auth-field__required required-tooltip" aria-hidden="true" data-tooltip="<?= sanitize((string)__('errors.required_field')) ?>">*</span>
                </label>
                <div class="auth-field__control">
                    <i class="fa-solid fa-lock auth-field__icon" aria-hidden="true"></i>
                    <input type="password"
                           id="new-password"
                           name="password"
                           required
                           autofocus
                           autocomplete="new-password"
                           placeholder="<?= sanitize((string)__('auth.new_password_placeholder')) ?>"
                           class="auth-input auth-input--has-toggle <?= $error !== null ? 'auth-input--invalid' : '' ?>"
                           <?= $error !== null ? 'aria-invalid="true"' : '' ?> />
                    <button type="button"
                            class="auth-field__toggle-btn"
                            data-password-toggle="new-password"
                            data-label-show="<?= sanitize((string)__('auth.show_password')) ?>"
                            data-label-hide="<?= sanitize((string)__('auth.hide_password')) ?>"
                            aria-label="<?= sanitize((string)__('auth.show_password')) ?>"
                            title="<?= sanitize((string)__('auth.show_password')) ?>">
                        <i class="fa-solid fa-eye auth-field__toggle-icon" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="auth-field__hint hidden text-warning" data-caps-warning>
                    <i class="fa-solid fa-triangle-exclamation mr-1" aria-hidden="true"></i>
                    <?= sanitize((string)__('auth.caps_lock_on')) ?>
                </div>
                <div class="auth-field__hint">
                    <?= sanitize((string)__('auth.password_rules_hint')) ?>
                </div>
            </div>

            <div class="auth-field <?= $error !== null ? 'auth-field--error' : '' ?>">
                <label for="new-password-confirmation" class="auth-field__label">
                    <?= sanitize((string)__('auth.password_confirmation')) ?>
                    <span class="auth-field__required required-tooltip" aria-hidden="true" data-tooltip="<?= sanitize((string)__('errors.required_field')) ?>">*</span>
                </label>
                <div class="auth-field__control">
                    <i class="fa-solid fa-shield-halved auth-field__icon" aria-hidden="true"></i>
                    <input type="password"
                           id="new-password-confirmation"
                           name="password_confirmation"
                           required
                           autocomplete="new-password"
                           placeholder="<?= sanitize((string)__('auth.password_confirmation_placeholder')) ?>"
                           class="auth-input auth-input--has-toggle <?= $error !== null ? 'auth-input--invalid' : '' ?>"
                           <?= $error !== null ? 'aria-invalid="true"' : '' ?> />
                    <button type="button"
                            class="auth-field__toggle-btn"
                            data-password-toggle="new-password-confirmation"
                            data-label-show="<?= sanitize((string)__('auth.show_password')) ?>"
                            data-label-hide="<?= sanitize((string)__('auth.hide_password')) ?>"
                            aria-label="<?= sanitize((string)__('auth.show_password')) ?>"
                            title="<?= sanitize((string)__('auth.show_password')) ?>">
                        <i class="fa-solid fa-eye auth-field__toggle-icon" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="auth-btn auth-btn--primary auth-btn--block" data-loading-text="<?= sanitize((string)__('auth.updating_password')) ?>">
                <span class="auth-btn__spinner hidden" data-spinner aria-hidden="true"><i class="fa-solid fa-circle-notch fa-spin mr-1.5"></i></span>
                <span data-submit-text><?= sanitize((string)__('auth.update_password_button')) ?></span>
                <i class="fa-solid fa-check ml-1.5" aria-hidden="true"></i>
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
