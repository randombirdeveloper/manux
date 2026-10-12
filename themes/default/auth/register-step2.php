<?php

declare(strict_types=1);

$flowId = (string)($flowId ?? '');
$username = (string)($username ?? '');
$email = (string)($email ?? '');
$termsRequired = !empty($termsRequired);
$termsUrl = (string)($termsUrl ?? '');
$privacyUrl = (string)($privacyUrl ?? '');
$errors = is_array($errors ?? null) ? $errors : [];
?>
<div class="auth-card">
    <div class="auth-card__header">
        <div class="auth-steps" role="navigation" aria-label="<?= sanitize((string)__('auth.registration_steps')) ?>">
            <div class="auth-step auth-step--completed">
                <span class="auth-step__badge"><i class="fa-solid fa-check" aria-hidden="true"></i></span>
                <span class="auth-step__name"><?= sanitize((string)__('auth.step_1_title')) ?></span>
            </div>
            <div class="auth-step__separator auth-step__separator--completed" aria-hidden="true"></div>
            <div class="auth-step auth-step--active" aria-current="step">
                <span class="auth-step__badge">2</span>
                <span class="auth-step__name"><?= sanitize((string)__('auth.step_2_title')) ?></span>
            </div>
        </div>
        <h1 class="auth-card__title"><?= sanitize((string)__('auth.register_step2_heading')) ?></h1>
        <p class="auth-card__subtitle"><?= sanitize((string)__('auth.register_step2_subtitle')) ?></p>
    </div>

    <div class="auth-summary">
        <div class="auth-summary__row">
            <div class="auth-summary__item">
                <span class="auth-summary__label"><?= sanitize((string)__('auth.username')) ?>:</span>
                <span class="auth-summary__value"><?= sanitize($username) ?></span>
            </div>
            <div class="auth-summary__item">
                <span class="auth-summary__label"><?= sanitize((string)__('auth.email')) ?>:</span>
                <span class="auth-summary__value"><?= sanitize($email) ?></span>
            </div>
        </div>
        <a href="<?= sanitize(route('register') . '?flow_id=' . urlencode($flowId)) ?>" class="auth-link auth-link--sm auth-summary__edit">
            <i class="fa-solid fa-pen-to-square mr-1" aria-hidden="true"></i>
            <?= sanitize((string)__('auth.edit_account_details')) ?>
        </a>
    </div>

    <?php if (!empty($errors['general'])): ?>
        <div class="auth-alert auth-alert--error" role="alert">
            <i class="fa-solid fa-circle-exclamation auth-alert__icon" aria-hidden="true"></i>
            <div class="auth-alert__content">
                <span><?= sanitize((string)$errors['general']) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <form action="<?= sanitize(route('register.security')) ?>" method="POST" class="auth-form" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="flow_id" value="<?= sanitize($flowId) ?>" />

        <div class="auth-field <?= !empty($errors['password']) ? 'auth-field--error' : '' ?>">
            <label for="reg-password" class="auth-field__label">
                <?= sanitize((string)__('auth.password')) ?>
                <span class="auth-field__required required-tooltip" aria-hidden="true" data-tooltip="<?= sanitize((string)__('errors.required_field')) ?>">*</span>
            </label>
            <div class="auth-field__control">
                <i class="fa-solid fa-lock auth-field__icon" aria-hidden="true"></i>
                <input type="password"
                       id="reg-password"
                       name="password"
                       required
                       autofocus
                       autocomplete="new-password"
                       placeholder="<?= sanitize((string)__('auth.password_placeholder')) ?>"
                       class="auth-input auth-input--has-toggle <?= !empty($errors['password']) ? 'auth-input--invalid' : '' ?>"
                       aria-invalid="<?= !empty($errors['password']) ? 'true' : 'false' ?>"
                       <?php if (!empty($errors['password'])): ?>aria-describedby="reg-password-error"<?php endif; ?> />
                <button type="button"
                        class="auth-field__toggle-btn"
                        data-password-toggle="reg-password"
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
            <?php if (!empty($errors['password'])): ?>
                <div class="auth-field__error" id="reg-password-error" role="alert">
                    <i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i>
                    <?= sanitize((string)$errors['password']) ?>
                </div>
            <?php else: ?>
                <div class="auth-field__hint">
                    <?= sanitize((string)__('auth.password_rules_hint')) ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="auth-field <?= !empty($errors['password_confirmation']) ? 'auth-field--error' : '' ?>">
            <label for="reg-password-confirmation" class="auth-field__label">
                <?= sanitize((string)__('auth.password_confirmation')) ?>
                <span class="auth-field__required required-tooltip" aria-hidden="true" data-tooltip="<?= sanitize((string)__('errors.required_field')) ?>">*</span>
            </label>
            <div class="auth-field__control">
                <i class="fa-solid fa-shield-halved auth-field__icon" aria-hidden="true"></i>
                <input type="password"
                       id="reg-password-confirmation"
                       name="password_confirmation"
                       required
                       autocomplete="new-password"
                       placeholder="<?= sanitize((string)__('auth.password_confirmation_placeholder')) ?>"
                       class="auth-input auth-input--has-toggle <?= !empty($errors['password_confirmation']) ? 'auth-input--invalid' : '' ?>"
                       aria-invalid="<?= !empty($errors['password_confirmation']) ? 'true' : 'false' ?>"
                       <?php if (!empty($errors['password_confirmation'])): ?>aria-describedby="reg-confirmation-error"<?php endif; ?> />
                <button type="button"
                        class="auth-field__toggle-btn"
                        data-password-toggle="reg-password-confirmation"
                        data-label-show="<?= sanitize((string)__('auth.show_password')) ?>"
                        data-label-hide="<?= sanitize((string)__('auth.hide_password')) ?>"
                        aria-label="<?= sanitize((string)__('auth.show_password')) ?>"
                        title="<?= sanitize((string)__('auth.show_password')) ?>">
                    <i class="fa-solid fa-eye auth-field__toggle-icon" aria-hidden="true"></i>
                </button>
            </div>
            <?php if (!empty($errors['password_confirmation'])): ?>
                <div class="auth-field__error" id="reg-confirmation-error" role="alert">
                    <i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i>
                    <?= sanitize((string)$errors['password_confirmation']) ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($termsRequired || $termsUrl !== '' || $privacyUrl !== ''): ?>
            <div class="auth-form__row">
                <label class="auth-checkbox <?= !empty($errors['terms']) ? 'auth-field--error' : '' ?>">
                    <input type="checkbox"
                           id="reg-terms"
                           name="terms"
                           value="1"
                           <?= $termsRequired ? 'required' : '' ?>
                           class="auth-checkbox__input"
                           aria-invalid="<?= !empty($errors['terms']) ? 'true' : 'false' ?>" />
                    <span class="auth-checkbox__custom" aria-hidden="true"></span>
                    <span class="auth-checkbox__label">
                        <?php if ($termsUrl !== '' && $privacyUrl !== ''): ?>
                            <?= sprintf(
                                sanitize((string)__('auth.terms_and_privacy_agreement')),
                                '<a href="' . sanitize($termsUrl) . '" target="_blank" rel="noopener noreferrer" class="auth-link">' . sanitize((string)__('auth.terms_of_service')) . '</a>',
                                '<a href="' . sanitize($privacyUrl) . '" target="_blank" rel="noopener noreferrer" class="auth-link">' . sanitize((string)__('auth.privacy_policy')) . '</a>'
                            ) ?>
                        <?php elseif ($termsUrl !== ''): ?>
                            <?= sprintf(
                                sanitize((string)__('auth.terms_only_agreement')),
                                '<a href="' . sanitize($termsUrl) . '" target="_blank" rel="noopener noreferrer" class="auth-link">' . sanitize((string)__('auth.terms_of_service')) . '</a>'
                            ) ?>
                        <?php else: ?>
                            <?= sanitize((string)__('auth.accept_terms_label')) ?>
                        <?php endif; ?>
                    </span>
                </label>
                <?php if (!empty($errors['terms'])): ?>
                    <div class="auth-field__error" role="alert">
                        <i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i>
                        <?= sanitize((string)$errors['terms']) ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="auth-actions">
            <a href="<?= sanitize(route('register') . '?flow_id=' . urlencode($flowId)) ?>" class="auth-btn auth-btn--secondary">
                <i class="fa-solid fa-arrow-left mr-1.5" aria-hidden="true"></i>
                <?= sanitize((string)__('auth.back_button')) ?>
            </a>
            <button type="submit" class="auth-btn auth-btn--primary auth-btn--flex" data-loading-text="<?= sanitize((string)__('auth.creating_account')) ?>">
                <span class="auth-btn__spinner hidden" data-spinner aria-hidden="true"><i class="fa-solid fa-circle-notch fa-spin mr-1.5"></i></span>
                <span data-submit-text><?= sanitize((string)__('auth.create_account_submit')) ?></span>
                <i class="fa-solid fa-check ml-1.5" aria-hidden="true"></i>
            </button>
        </div>
    </form>
</div>
