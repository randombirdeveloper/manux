<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$form = FormBuilder::create(route('admin.notification_templates.store'), 'POST')
    ->setSubmitLabel(__('admin.common.save'))
    ->text('event_key', [
        'label' => __('admin.modules.notification_templates.event_key'),
        'required' => true,
        'placeholder' => 'user.welcome or post.reply',
        'icon' => 'fa-key',
    ])
    ->select('channel', [
        'mail' => __('admin.modules.notification_templates.channel_mail'),
        'database' => __('admin.modules.notification_templates.channel_database'),
        'broadcast' => __('admin.modules.notification_templates.channel_broadcast'),
    ], [
        'label' => __('admin.modules.notification_templates.channel'),
        'required' => true,
    ])
    ->text('subject', [
        'label' => __('admin.modules.notification_templates.subject'),
        'required' => true,
        'icon' => 'fa-heading',
    ])
    ->textarea('body_template', [
        'label' => __('admin.modules.notification_templates.body_template'),
        'required' => true,
        'rows' => 6,
    ]);
?>

<div class="admin-page-container max-w-4xl">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-plus"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.notification_templates.create_template')) ?></span>
                </h1>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.notification_templates') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.back')) ?></span>
            </a>
        </div>
    </div>

    <div class="admin-panel">
        <?= $form->render() ?>
    </div>
</div>
