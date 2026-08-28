<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$form = FormBuilder::create(route('admin.webhooks.update', ['id' => $webhook->id]), 'POST')
    ->setSubmitLabel(__('admin.common.save'))
    ->text('target_url', [
        'label' => __('admin.modules.webhooks.target_url'),
        'value' => $webhook->target_url ?? '',
        'required' => true,
        'icon' => 'fa-link',
    ])
    ->select('event', [
        'thread.created' => 'thread.created',
        'post.created' => 'post.created',
        'user.registered' => 'user.registered',
        'report.created' => 'report.created',
    ], [
        'label' => __('admin.modules.webhooks.events'),
        'value' => $webhook->event ?? 'thread.created',
        'required' => true,
    ])
    ->text('secret', [
        'label' => __('admin.modules.webhooks.secret'),
        'value' => $webhook->secret ?? '',
        'icon' => 'fa-key',
    ])
    ->checkbox('is_active', [
        'label' => __('admin.common.active'),
        'checked' => ($webhook->status ?? 'active') === 'active',
    ]);
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-pen-to-square text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.webhooks.edit_webhook'), ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
        </div>
        <div>
            <a href="<?= route('admin.webhooks') ?>" class="px-4 py-2 rounded-xl text-xs font-bold bg-dark-surface border border-dark-border text-dark-muted hover:text-white transition-all flex items-center gap-2 no-underline">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= htmlspecialchars(__('admin.common.back'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md">
        <?= $form->render() ?>
    </div>
</div>
