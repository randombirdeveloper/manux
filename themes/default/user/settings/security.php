<?php

declare(strict_types=1);

$user = $user ?? null;
$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();
$email = (string)($user->email ?? '');
$activePendingEmail = $activePendingEmail ?? null;
$hasPending = $activePendingEmail instanceof \App\Domain\Entities\PendingEmailChange;
$pendingNewEmail = $hasPending ? (string)$activePendingEmail->new_email : '';
$hasTwoFactor = !empty($user->two_factor_secret);
?>
<div class="profile-content-wrap space-y-8" id="profile-security-settings">
    <div class="profile-content-header mb-4">
        <h1 class="text-2xl font-bold text-color mb-1"><?= sanitize(__('theme.profile_nav.security')) ?></h1>
        <p class="text-sm text-muted m-0"><?= sanitize(__('theme.profile_nav.manage_account')) ?></p>
    </div>

    <div class="card p-6 border rounded-xl space-y-6">
        <div>
            <h2 class="text-lg font-bold text-color mb-1"><?= sanitize(__('members.email')) ?></h2>
            <p class="text-xs text-muted mb-4"><?= sanitize(__('members.email')) ?>: <span class="font-semibold text-color"><?= sanitize($email) ?></span></p>
        </div>

        <?php if ($hasPending): ?>
            <div class="p-4 rounded-xl border border-warning/30 bg-warning/10 space-y-3" id="pending-email-banner">
                <div class="flex items-start gap-3">
                    <i class="fa-solid fa-clock text-warning text-lg mt-0.5"></i>
                    <div class="space-y-1 flex-1">
                        <h3 class="font-bold text-color text-sm"><?= sanitize(__('members.pending_email_notice')) ?></h3>
                        <p class="text-xs text-muted m-0">
                            <?= sanitize(str_replace(':email', $pendingNewEmail, (string)__('members.pending_email_info'))) ?>
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <button type="button"
                            id="btn-resend-email-change"
                            class="btn btn--outline btn--sm"
                            data-endpoint="<?= sanitize(route('api.v1.post.user.email_change.resend')) ?>"
                            data-method="POST"
                            data-csrf="<?= sanitize($csrfToken) ?>">
                        <i class="fa-solid fa-paper-plane mr-1.5"></i><?= sanitize(__('members.resend_confirmation')) ?>
                    </button>

                    <button type="button"
                            id="btn-cancel-email-change"
                            class="btn btn--danger btn--sm"
                            data-endpoint="<?= sanitize(route('api.v1.post.user.email_change.cancel')) ?>"
                            data-method="POST"
                            data-csrf="<?= sanitize($csrfToken) ?>"
                            data-swal-confirm-yes="<?= sanitize(__('admin.common.confirm_yes')) ?>"
                            data-swal-confirm-no="<?= sanitize(__('admin.common.confirm_no')) ?>"
                            data-confirm="<?= sanitize(__('members.cancel_request')) ?>">
                        <i class="fa-solid fa-xmark mr-1.5"></i><?= sanitize(__('members.cancel_request')) ?>
                    </button>
                </div>
            </div>
        <?php else: ?>
            <form id="email-change-form" class="space-y-4" data-ajax-profile-form method="POST" action="<?= sanitize(route('api.v1.post.user.email_change.request')) ?>">
                <input type="hidden" name="csrf_token" value="<?= sanitize($csrfToken) ?>" />

                <div class="form-group space-y-1.5">
                    <label for="new_email" class="block text-sm font-semibold text-color">
                        <?= sanitize(__('members.email')) ?>
                    </label>
                    <input type="email"
                           id="new_email"
                           name="email"
                           class="form-control w-full"
                           required />
                </div>

                <div class="form-group space-y-1.5">
                    <label for="email_change_password" class="block text-sm font-semibold text-color">
                        <?= sanitize(__('members.current_password')) ?>
                    </label>
                    <input type="password"
                           id="email_change_password"
                           name="current_password"
                           class="form-control w-full"
                           required
                           autocomplete="current-password"
                           placeholder="••••••••" />
                </div>

                <div class="flex items-center justify-end pt-2">
                    <button type="submit" class="btn btn--primary">
                        <i class="fa-solid fa-envelope mr-1.5"></i><?= sanitize(__('members.save_changes')) ?>
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <div class="card p-6 border rounded-xl space-y-6">
        <div>
            <h2 class="text-lg font-bold text-color mb-1"><?= sanitize(__('members.new_password')) ?></h2>
            <p class="text-xs text-muted mb-4"><?= sanitize(__('auth.password_desc') ?? __('members.password_updated_successfully')) ?></p>
        </div>

        <form id="password-change-form" class="space-y-4" data-ajax-profile-form method="POST" action="<?= sanitize(route('api.v1.put.user.password')) ?>">
            <input type="hidden" name="_method" value="PUT" />
            <input type="hidden" name="csrf_token" value="<?= sanitize($csrfToken) ?>" />

            <div class="form-group space-y-1.5">
                <label for="current_password" class="block text-sm font-semibold text-color">
                    <?= sanitize(__('members.current_password')) ?>
                </label>
                <input type="password"
                       id="current_password"
                       name="current_password"
                       class="form-control w-full"
                       required
                       autocomplete="current-password"
                       placeholder="••••••••" />
            </div>

            <div class="form-group space-y-1.5">
                <label for="new_password" class="block text-sm font-semibold text-color">
                    <?= sanitize(__('members.new_password')) ?>
                </label>
                <input type="password"
                       id="new_password"
                       name="new_password"
                       class="form-control w-full"
                       required
                       minlength="8"
                       autocomplete="new-password"
                       placeholder="••••••••" />
            </div>

            <div class="form-group space-y-1.5">
                <label for="new_password_confirmation" class="block text-sm font-semibold text-color">
                    <?= sanitize(__('members.confirm_new_password')) ?>
                </label>
                <input type="password"
                       id="new_password_confirmation"
                       name="new_password_confirmation"
                       class="form-control w-full"
                       required
                       minlength="8"
                       autocomplete="new-password"
                       placeholder="••••••••" />
            </div>

            <div class="flex items-center justify-end pt-2">
                <button type="submit" class="btn btn--primary">
                    <i class="fa-solid fa-key mr-1.5"></i><?= sanitize(__('members.save_changes')) ?>
                </button>
            </div>
        </form>
    </div>

    <div class="card p-6 border rounded-xl flex items-center justify-between flex-wrap gap-4">
        <div class="space-y-1">
            <h2 class="text-base font-bold text-color"><?= sanitize(__('members.sessions_management')) ?></h2>
            <p class="text-xs text-muted m-0"><?= sanitize(__('sessions.title')) ?></p>
        </div>
        <a href="<?= sanitize(route('user.sessions.index')) ?>" class="btn btn--outline btn--sm">
            <i class="fa-solid fa-desktop mr-1.5"></i><?= sanitize(__('sessions.title')) ?>
        </a>
    </div>
</div>
