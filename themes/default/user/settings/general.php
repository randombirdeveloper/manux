<?php

declare(strict_types=1);

$user = $user ?? null;
$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();
$username = (string)($user->username ?? '');
$customTitle = (string)($user->custom_title ?? '');
$signature = (string)($user->signature ?? '');
$birthday = (string)($user->birthday ?? '');
$version = (int)($user->version ?? 1);
?>
<div class="profile-content-wrap space-y-6">
    <div class="profile-content-header mb-4">
        <h1 class="text-2xl font-bold text-color mb-1"><?= sanitize(__('theme.profile_nav.general_info')) ?></h1>
        <p class="text-sm text-muted m-0"><?= sanitize(__('theme.profile_nav.manage_account')) ?></p>
    </div>

    <div class="card p-6 border rounded-xl">
        <form id="profile-general-form" class="space-y-6" data-ajax-profile-form method="POST" action="<?= sanitize(route('api.v1.patch.user.profile')) ?>">
            <input type="hidden" name="_method" value="PATCH" />
            <input type="hidden" name="csrf_token" value="<?= sanitize($csrfToken) ?>" />
            <input type="hidden" name="version" value="<?= $version ?>" />

            <div class="form-group space-y-1.5">
                <label for="username" class="block text-sm font-semibold text-color">
                    <?= sanitize(__('members.username')) ?>
                </label>
                <input type="text"
                       id="username"
                       name="username"
                       class="form-control w-full"
                       value="<?= sanitize($username) ?>"
                       required
                       minlength="3"
                       maxlength="100" />
            </div>

            <div class="form-group space-y-1.5">
                <label for="custom_title" class="block text-sm font-semibold text-color">
                    <?= sanitize(__('members.custom_title')) ?>
                </label>
                <input type="text"
                       id="custom_title"
                       name="custom_title"
                       class="form-control w-full"
                       value="<?= sanitize($customTitle) ?>"
                       maxlength="100"
                       placeholder="<?= sanitize(__('members.custom_title')) ?>" />
            </div>

            <div class="form-group space-y-1.5">
                <label for="birthday" class="block text-sm font-semibold text-color">
                    <?= sanitize(__('theme.profile.birthday_date')) ?>
                </label>
                <input type="date"
                       id="birthday"
                       name="birthday"
                       class="form-control w-full"
                       value="<?= sanitize($birthday) ?>" />
            </div>

            <div class="form-group space-y-1.5">
                <label for="signature" class="block text-sm font-semibold text-color">
                    <?= sanitize(__('members.signature')) ?>
                </label>
                <textarea id="signature"
                          name="signature"
                          rows="4"
                          class="form-control w-full"
                          maxlength="2000"
                          placeholder="<?= sanitize(__('members.signature')) ?>"><?= sanitize($signature) ?></textarea>
            </div>

            <div class="form-group space-y-1.5 border-t pt-4">
                <label for="current_password" class="block text-sm font-semibold text-color">
                    <?= sanitize(__('members.current_password')) ?>
                </label>
                <input type="password"
                       id="current_password"
                       name="current_password"
                       class="form-control w-full"
                       autocomplete="current-password"
                       placeholder="••••••••" />
                <p class="text-xs text-muted mt-1"><?= sanitize(__('theme.profile.security_password_hint') ?? __('members.invalid_current_password')) ?></p>
            </div>

            <div class="flex items-center justify-end pt-2">
                <button type="submit" class="btn btn--primary">
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i><?= sanitize(__('members.save_changes')) ?>
                </button>
            </div>
        </form>
    </div>
</div>
