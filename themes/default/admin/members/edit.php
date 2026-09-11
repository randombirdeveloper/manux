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

<div class="space-y-6 max-w-4xl mx-auto">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-user-pen text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.members.edit_member'), ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars($user->username) ?></span>
            </h1>
        </div>
        <a href="<?= route('admin.members') ?>" class="bg-dark-surface hover:bg-dark-elevated text-dark-muted hover:text-white text-xs font-semibold px-4 py-2 rounded-lg border border-dark-border transition-all flex items-center gap-2">
            <i class="fa-solid fa-arrow-left"></i>
            <span><?= htmlspecialchars(__('admin.common.cancel'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-xl p-6">
        <?= $memberForm->render() ?>
    </div>
</div>
