<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$roleOptions = [];
if (!empty($roles)) {
    foreach ($roles as $r) {
        $roleOptions[$r->id] = $r->name;
    }
}

$updateUrl = route('admin.members.update', ['id' => $user->id]);
$memberForm = FormBuilder::create($updateUrl, 'POST')
    ->setSubmitLabel(__('admin.common.save'))
    ->text('username', [
        'label' => __('admin.modules.members.username'),
        'value' => $user->username,
        'required' => true,
        'icon' => 'fa-user',
    ])
    ->email('email', [
        'label' => __('admin.modules.members.email'),
        'value' => $user->email,
        'required' => true,
        'icon' => 'fa-envelope',
    ])
    ->password('password', [
        'label' => __('admin.common.password'),
        'placeholder' => __('admin.modules.members.password_placeholder_edit'),
        'icon' => 'fa-lock',
    ])
    ->select('role_id', $roleOptions, [
        'label' => __('admin.modules.members.role'),
        'value' => (string)($user->role_id ?? 5),
        'required' => true,
        'icon' => 'fa-shield',
    ]);
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-user-pen"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.members.edit_member')) ?>: <?= sanitize($user->username) ?></span>
                </h1>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.members') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.cancel')) ?></span>
            </a>
        </div>
    </div>

    <div class="admin-panel">
        <?= $memberForm->render() ?>
    </div>
</div>
