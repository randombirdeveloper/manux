<?php

declare(strict_types=1);

$identifier = (string)($identifier ?? '');
$returnTo = (string)($returnTo ?? '');
$error = isset($error) && $error !== '' ? (string)$error : null;
$retryAfter = (int)($retryAfter ?? 0);
$captchaRequired = !empty($captchaRequired);
?>
<div class="auth-card">
    <div class="auth-card__header">
        <h1 class="auth-card__title"><?= sanitize((string)__('auth.login_title')) ?></h1>
        <p class="auth-card__subtitle"><?= sanitize((string)__('auth.login_subtitle')) ?></p>
    </div>

    <?php if ($error !== null): ?>
        <div class="auth-alert auth-alert--error" role="alert" id="login-error-alert">
            <i class="fa-solid fa-circle-exclamation auth-alert__icon" aria-hidden="true"></i>
            <div class="auth-alert__content">
                <span><?= sanitize($error) ?></span>
                <?php if ($retryAfter > 0): ?>
                    <div class="auth-alert__subtext">
                        <?= sanitize((string)__('auth.too_many_attempts', ['seconds' => $retryAfter])) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <form action="<?= sanitize(route('login.post')) ?>" method="POST" class="auth-form" novalidate>
        <?= csrf_field() ?>
        <?php if ($returnTo !== ''): ?>
            <input type="hidden" name="return_to" value="<?= sanitize($returnTo) ?>" />
        <?php endif; ?>

        <div class="auth-field <?= $error !== null ? 'auth-field--error' : '' ?>">
            <label for="login-identifier" class="auth-field__label">
                <?= sanitize((string)__('auth.identifier')) ?>
                <span class="auth-field__required required-tooltip" aria-hidden="true" data-tooltip="<?= sanitize((string)__('errors.required_field')) ?>">*</span>
            </label>
            <div class="auth-field__control">
                <i class="fa-solid fa-user auth-field__icon" aria-hidden="true"></i>
                <input type="text"
                       id="login-identifier"
                       name="identifier"
                       value="<?= sanitize($identifier) ?>"
                       required
                       autofocus
                       autocomplete="username"
                       placeholder="<?= sanitize((string)__('auth.identifier_placeholder')) ?>"
                       class="auth-input <?= $error !== null ? 'auth-input--invalid' : '' ?>"
                       aria-invalid="<?= $error !== null ? 'true' : 'false' ?>" <?= $error !== null ? 'aria-describedby="login-error-alert"' : '' ?> />
                <input type="hidden" name="email" id="login-legacy-email" value="<?= sanitize($identifier) ?>" />
            </div>
        </div>

        <div class="auth-field <?= $error !== null ? 'auth-field--error' : '' ?>">
            <div class="auth-field__header">
                <label for="login-password" class="auth-field__label">
                    <?= sanitize((string)__('auth.password')) ?>
                    <span class="auth-field__required required-tooltip" aria-hidden="true" data-tooltip="<?= sanitize((string)__('errors.required_field')) ?>">*</span>
                </label>
                <a href="<?= sanitize(route('password.request')) ?>" class="auth-link auth-link--sm">
                    <?= sanitize((string)__('auth.forgot_password_link')) ?>
                </a>
            </div>
            <div class="auth-field__control">
                <i class="fa-solid fa-lock auth-field__icon" aria-hidden="true"></i>
                <input type="password"
                       id="login-password"
                       name="password"
                       required
                       autocomplete="current-password"
                       placeholder="<?= sanitize((string)__('auth.password_placeholder')) ?>"
                       class="auth-input auth-input--has-toggle <?= $error !== null ? 'auth-input--invalid' : '' ?>"
                       <?= $error !== null ? 'aria-invalid="true"' : '' ?> />
                <button type="button"
                        class="auth-field__toggle-btn"
                        data-password-toggle="login-password"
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
        </div>

        <div class="auth-form__row">
            <label class="auth-checkbox">
                <input type="checkbox" id="login-remember" name="remember" value="1" class="auth-checkbox__input" />
                <span class="auth-checkbox__custom" aria-hidden="true"></span>
                <span class="auth-checkbox__label"><?= sanitize((string)__('auth.remember_me')) ?></span>
            </label>
        </div>

        <?php if ($captchaRequired): ?>
            <div class="auth-field">
                <label for="login-captcha" class="auth-field__label"><?= sanitize((string)__('auth.captcha_label')) ?></label>
                <input type="text" id="login-captcha" name="captcha" required class="auth-input" />
            </div>
        <?php endif; ?>

        <button type="submit" class="auth-btn auth-btn--primary auth-btn--block" data-loading-text="<?= sanitize((string)__('auth.logging_in')) ?>">
            <span class="auth-btn__spinner hidden" data-spinner aria-hidden="true"><i class="fa-solid fa-circle-notch fa-spin mr-1.5"></i></span>
            <span data-submit-text><?= sanitize((string)__('auth.login_submit')) ?></span>
        </button>
    </form>

    <?php if (function_exists('render_plugin_hook')): ?>
        <?php $socialButtons = render_plugin_hook('auth_social_buttons'); ?>
        <?php if (!empty($socialButtons)): ?>
            <div class="auth-divider">
                <span class="auth-divider__text"><?= sanitize((string)__('auth.or_continue_with')) ?></span>
            </div>
            <div class="auth-social">
                <?= $socialButtons ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="auth-card__footer">
        <span class="auth-card__footer-text"><?= sanitize((string)__('auth.no_account')) ?></span>
        <a href="<?= sanitize(route('register')) ?>" class="auth-link auth-link--strong">
            <?= sanitize((string)__('auth.create_account')) ?>
        </a>
    </div>
</div>
