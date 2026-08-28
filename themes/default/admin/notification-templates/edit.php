<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$form = FormBuilder::create(route('admin.notification_templates.update', ['id' => $template['id']]), 'POST')
    ->setSubmitLabel(__('admin.common.save'))
    ->text('event_key', [
        'label' => __('admin.modules.notification_templates.event_key'),
        'value' => $template['event_key'] ?? $template['key'] ?? '',
        'required' => true,
        'icon' => 'fa-key',
    ])
    ->select('channel', [
        'mail' => 'Email (SMTP)',
        'database' => 'Database Notification',
        'broadcast' => 'Realtime Broadcast',
    ], [
        'label' => __('admin.modules.notification_templates.channel'),
        'value' => $template['channel'] ?? 'mail',
        'required' => true,
    ])
    ->text('subject', [
        'label' => __('admin.modules.notification_templates.subject'),
        'value' => $template['subject'] ?? '',
        'required' => true,
        'icon' => 'fa-heading',
    ])
    ->textarea('body_template', [
        'label' => __('admin.modules.notification_templates.body_template'),
        'value' => $template['body_template'] ?? '',
        'required' => true,
        'rows' => 6,
    ]);
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-pen-to-square text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.notification_templates.edit_template'), ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
        </div>
        <div>
            <a href="<?= route('admin.notification_templates') ?>" class="px-4 py-2 rounded-xl text-xs font-bold bg-dark-surface border border-dark-border text-dark-muted hover:text-white transition-all flex items-center gap-2 no-underline">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= htmlspecialchars(__('admin.common.back'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md">
        <?= $form->render() ?>
    </div>
</div>
