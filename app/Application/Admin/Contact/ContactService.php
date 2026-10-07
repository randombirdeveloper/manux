<?php

declare(strict_types=1);

namespace App\Application\Admin\Contact;

use App\Settings\SettingsSchemaManager;

final class ContactService
{
    public function __construct(
        private readonly SettingsSchemaManager $settingsManager
    ) {
    }

    public function getContactData(): array
    {
        return [
            'email' => (string)$this->settingsManager->getSetting('contact_email', 'support@manux.local'),
            'phone' => (string)$this->settingsManager->getSetting('contact_phone', '+90 (212) 555-0199'),
            'address' => (string)$this->settingsManager->getSetting('contact_address', 'Teknopark Istanbul, Block B No:402, Istanbul / Turkey'),
            'hours' => (string)$this->settingsManager->getSetting('contact_hours', 'Mon-Fri: 09:00 - 18:00 (GMT+3)'),
        ];
    }

    public function saveContactData(array $body): void
    {
        $settings = [
            'contact_email' => (string)($body['email'] ?? ''),
            'contact_phone' => (string)($body['phone'] ?? ''),
            'contact_address' => (string)($body['address'] ?? ''),
            'contact_hours' => (string)($body['hours'] ?? ''),
        ];

        $this->settingsManager->saveSettings($settings);
    }
}
