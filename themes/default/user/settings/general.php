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

            <?= render_form_input([
                'id' => 'username',
                'name' => 'username',
                'label' => __('members.username'),
                'value' => $username,
                'icon' => 'fa-solid fa-user',
                'required' => true,
                'minlength' => 3,
                'maxlength' => 100,
            ]) ?>

            <?= render_form_input([
                'id' => 'custom_title',
                'name' => 'custom_title',
                'label' => __('members.custom_title'),
                'value' => $customTitle,
                'placeholder' => __('members.custom_title'),
                'icon' => 'fa-solid fa-id-badge',
                'maxlength' => 100,
            ]) ?>

            <?= render_form_input([
                'id' => 'birthday',
                'name' => 'birthday',
                'type' => 'date',
                'label' => __('theme.profile.birthday_date'),
                'value' => $birthday,
                'icon' => 'fa-solid fa-cake-candles',
            ]) ?>

            <?= render_form_textarea([
                'id' => 'signature',
                'name' => 'signature',
                'label' => __('members.signature'),
                'value' => $signature,
                'placeholder' => __('members.signature'),
                'icon' => 'fa-solid fa-signature',
                'rows' => 4,
                'maxlength' => 2000,
            ]) ?>

            <?= render_form_input([
                'id' => 'current_password',
                'name' => 'current_password',
                'type' => 'password',
                'label' => __('members.current_password'),
                'placeholder' => '••••••••',
                'icon' => 'fa-solid fa-lock',
                'autocomplete' => 'current-password',
                'help' => __('theme.profile.security_password_hint') ?? __('members.invalid_current_password'),
                'group_class' => 'form-group space-y-1.5 border-t pt-4',
            ]) ?>

            <div class="flex items-center justify-end pt-2">
                <button type="submit" class="btn btn--primary">
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i><?= sanitize(__('members.save_changes')) ?>
                </button>
            </div>
        </form>
    </div>
</div>
