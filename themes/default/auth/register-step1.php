<?php

declare(strict_types=1);

$flowId = (string)($flowId ?? '');
$username = (string)($username ?? '');
$email = (string)($email ?? '');
$errors = is_array($errors ?? null) ? $errors : [];
?>
<div class="auth-card">
    <div class="auth-card__header">
        <div class="auth-steps" role="navigation" aria-label="<?= sanitize((string)__('auth.registration_steps')) ?>">
            <div class="auth-step auth-step--active" aria-current="step">
                <span class="auth-step__badge">1</span>
                <span class="auth-step__name"><?= sanitize((string)__('auth.step_1_title')) ?></span>
            </div>
            <div class="auth-step__separator" aria-hidden="true"></div>
            <div class="auth-step">
                <span class="auth-step__badge">2</span>
                <span class="auth-step__name"><?= sanitize((string)__('auth.step_2_title')) ?></span>
            </div>
        </div>
        <h1 class="auth-card__title"><?= sanitize((string)__('auth.register_step1_heading')) ?></h1>
        <p class="auth-card__subtitle"><?= sanitize((string)__('auth.register_step1_subtitle')) ?></p>
    </div>

    <?php if (!empty($errors['general'])): ?>
        <div class="auth-alert auth-alert--error" role="alert">
            <i class="fa-solid fa-circle-exclamation auth-alert__icon" aria-hidden="true"></i>
            <div class="auth-alert__content">
                <span><?= sanitize((string)$errors['general']) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <form action="<?= sanitize(route('register.account')) ?>" method="POST" class="auth-form" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="flow_id" value="<?= sanitize($flowId) ?>" />

        <div class="auth-field <?= !empty($errors['username']) ? 'auth-field--error' : '' ?>">
            <label for="reg-username" class="auth-field__label">
                <?= sanitize((string)__('auth.username')) ?>
                <span class="auth-field__required required-tooltip" aria-hidden="true" data-tooltip="<?= sanitize((string)__('errors.required_field')) ?>">*</span>
            </label>
            <div class="auth-field__control">
                <i class="fa-solid fa-user auth-field__icon" aria-hidden="true"></i>
                <input type="text"
                       id="reg-username"
                       name="username"
                       value="<?= sanitize($username) ?>"
                       required
                       autofocus
                       maxlength="100"
                       autocomplete="username"
                       placeholder="<?= sanitize((string)__('auth.username_placeholder')) ?>"
                       class="auth-input <?= !empty($errors['username']) ? 'auth-input--invalid' : '' ?>"
                       aria-invalid="<?= !empty($errors['username']) ? 'true' : 'false' ?>" <?= !empty($errors['username']) ? 'aria-describedby="reg-username-error"' : '' ?> />
            </div>
            <?php if (!empty($errors['username'])): ?>
                <div class="auth-field__error" id="reg-username-error" role="alert">
                    <i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i>
                    <?= sanitize((string)$errors['username']) ?>
                </div>
            <?php else: ?>
                <div class="auth-field__hint">
                    <?= sanitize((string)__('auth.username_hint')) ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="auth-field <?= !empty($errors['email']) ? 'auth-field--error' : '' ?>">
            <label for="reg-email" class="auth-field__label">
                <?= sanitize((string)__('auth.email')) ?>
                <span class="auth-field__required required-tooltip" aria-hidden="true" data-tooltip="<?= sanitize((string)__('errors.required_field')) ?>">*</span>
            </label>
            <div class="auth-field__control">
                <i class="fa-solid fa-envelope auth-field__icon" aria-hidden="true"></i>
                <input type="email"
                       id="reg-email"
                       name="email"
                       value="<?= sanitize($email) ?>"
                       required
                       autocomplete="email"
                       placeholder="<?= sanitize((string)__('auth.email_placeholder')) ?>"
                       class="auth-input <?= !empty($errors['email']) ? 'auth-input--invalid' : '' ?>"
                       aria-invalid="<?= !empty($errors['email']) ? 'true' : 'false' ?>" <?= !empty($errors['email']) ? 'aria-describedby="reg-email-error"' : '' ?> />
            </div>
            <?php if (!empty($errors['email'])): ?>
                <div class="auth-field__error" id="reg-email-error" role="alert">
                    <i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i>
                    <?= sanitize((string)$errors['email']) ?>
                </div>
            <?php else: ?>
                <div class="auth-field__hint">
                    <?= sanitize((string)__('auth.email_hint')) ?>
                </div>
            <?php endif; ?>
        </div>

        <button type="submit" class="auth-btn auth-btn--primary auth-btn--block" data-loading-text="<?= sanitize((string)__('auth.continuing')) ?>">
            <span class="auth-btn__spinner hidden" data-spinner aria-hidden="true"><i class="fa-solid fa-circle-notch fa-spin mr-1.5"></i></span>
            <span data-submit-text><?= sanitize((string)__('auth.continue_to_security')) ?></span>
            <i class="fa-solid fa-arrow-right ml-1.5" aria-hidden="true"></i>
        </button>
    </form>

    <div class="auth-card__footer">
        <span class="auth-card__footer-text"><?= sanitize((string)__('auth.already_have_account')) ?></span>
        <a href="<?= sanitize(route('login')) ?>" class="auth-link auth-link--strong">
            <?= sanitize((string)__('auth.login_title')) ?>
        </a>
    </div>
</div>
