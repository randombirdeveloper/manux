<?php
use App\Form\FormBuilder;

$contactForm = FormBuilder::create(route('admin.contact'), 'POST')
    ->setSubmitLabel(__('admin.common.save'))
    ->email('email', [
        'label' => __('admin.modules.contact.email'),
        'value' => $contact['email'] ?? '',
        'icon' => 'fa-envelope',
    ])
    ->text('phone', [
        'label' => __('admin.modules.contact.phone'),
        'value' => $contact['phone'] ?? '',
        'icon' => 'fa-phone',
    ])
    ->text('address', [
        'label' => __('admin.modules.contact.address'),
        'value' => $contact['address'] ?? '',
        'icon' => 'fa-location-dot',
    ])
    ->text('hours', [
        'label' => __('admin.modules.contact.hours'),
        'value' => $contact['hours'] ?? '',
        'icon' => 'fa-clock',
    ]);
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
            <i class="fa-solid fa-headset text-brand-600"></i>
            <span><?= __('admin.modules.contact.title') ?></span>
        </h1>
    </div>

    <!-- Contact Form Card via FormBuilder -->
    <div class="bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md">
        <?= $contactForm->render() ?>
    </div>
</div>
