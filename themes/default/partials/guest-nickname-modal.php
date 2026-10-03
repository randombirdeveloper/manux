<?php

declare(strict_types=1);

$guestService = new \App\Auth\GuestIdentityService();
$storedNickname = (string)($guestService->getStoredNickname() ?? '');
$endpoint = function_exists('url') ? url('/api/v1/auth/guest-nickname') : '/api/v1/auth/guest-nickname';
$loginUrl = route('login');

$title = (string)__('auth.guest_nickname_title');
$desc = (string)__('auth.guest_nickname_desc');
$label = (string)__('auth.guest_nickname_label');
$placeholder = (string)__('auth.guest_nickname_placeholder');
$submitText = (string)__('auth.guest_nickname_submit');
$cancelText = (string)__('admin.common.cancel');
$orLoginPrompt = (string)__('auth.or_login_prompt');
$loginLinkText = (string)__('auth.redirect_to_login');
$savedMsg = (string)__('auth.guest_nickname_saved');
$requiredMsg = (string)__('auth.guest_nickname_required');
?>
<div id="guest-nickname-modal" class="guest-nickname-modal hidden fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4" role="dialog" aria-modal="true" aria-labelledby="guest-nickname-title"
     data-endpoint="<?= sanitize($endpoint) ?>"
     data-msg-saved="<?= sanitize($savedMsg) ?>"
     data-msg-required="<?= sanitize($requiredMsg) ?>">
    <div class="guest-nickname-modal__card card max-w-md w-full p-6 rounded-2xl bg-surface-elevated border border-white/10 shadow-2xl animate-fade-in">
        <div class="guest-nickname-modal__header flex items-center justify-between pb-3 mb-4 border-b border-white/10">
            <div class="flex items-center gap-3">
                <div class="category-card__icon category-card__icon--sm text-sm text-primary">
                    <i class="fa-solid fa-user-pen"></i>
                </div>
                <h3 id="guest-nickname-title" class="text-lg font-bold m-0"><?= sanitize($title) ?></h3>
            </div>
            <button type="button" class="btn btn--ghost btn--xs guest-nickname-modal__close text-muted hover:text-white" aria-label="<?= sanitize($cancelText) ?>">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <p class="text-sm text-muted mb-4"><?= sanitize($desc) ?></p>

        <form id="guest-nickname-form" class="flex flex-col gap-4">
            <?= function_exists('csrf_field') ? csrf_field() : '' ?>
            <div class="form-group">
                <label for="modal-guest-nickname-input" class="block text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">
                    <?= sanitize($label) ?> <span class="text-danger">*</span>
                </label>
                <div class="input-icon-wrapper">
                    <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-user-pen"></i></span>
                    <input type="text" id="modal-guest-nickname-input" name="nickname" required minlength="3" maxlength="30" value="<?= sanitize($storedNickname) ?>" placeholder="<?= sanitize($placeholder) ?>" class="form-input input-with-icon w-full rounded-xl p-3 bg-surface border border-white/10 text-white" />
                </div>
                <div id="guest-nickname-feedback" class="text-xs text-danger mt-1.5 hidden"></div>
            </div>

            <div class="flex items-center justify-between pt-2">
                <span class="text-xs text-muted">
                    <?= sanitize($orLoginPrompt) ?>
                    <a href="<?= sanitize($loginUrl) ?>" class="text-primary hover:underline ml-1 font-semibold"><?= sanitize($loginLinkText) ?></a>
                </span>
                <div class="flex items-center gap-2">
                    <button type="button" class="btn btn--ghost btn--sm guest-nickname-modal__cancel">
                        <?= sanitize($cancelText) ?>
                    </button>
                    <button type="submit" id="guest-nickname-submit-btn" class="btn btn--primary btn--sm inline-flex items-center gap-2">
                        <i class="fa-solid fa-check text-xs"></i>
                        <span><?= sanitize($submitText) ?></span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
