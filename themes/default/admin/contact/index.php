<?php

declare(strict_types=1);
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

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-headset"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.contact.title')) ?></span>
                </h1>
            </div>
        </div>
    </div>

    <div class="admin-panel">
        <?= $contactForm->render() ?>
    </div>
</div>
