<?php

declare(strict_types=1);

namespace App\Mail\Domain\Purposes;

final class NotificationPurpose extends AbstractMailPurpose
{
    public function getIdentifier(): string
    {
        return 'notification';
    }

    public function getName(): string
    {
        return __('mail_templates.purposes.notification.name');
    }

    public function getDescription(): string
    {
        return __('mail_templates.purposes.notification.description');
    }

    public function getDefaultLayoutId(): string
    {
        return 'minimal';
    }

    public function getAvailableVariables(): array
    {
        return [
            'app_name' => __('mail_templates.variables.app_name'),
            'title' => __('mail_templates.variables.title'),
            'message' => __('mail_templates.variables.message'),
            'action_url' => __('mail_templates.variables.action_url'),
        ];
    }

    public function getSampleData(string $locale = 'tr'): array
    {
        return [
            'app_name' => defined('APP_NAME') ? APP_NAME : 'Forum',
            'title' => __('mail_templates.purposes.notification.sample_title', [], $locale),
            'message' => __('mail_templates.purposes.notification.sample_message', [], $locale),
            'action_url' => 'https://example.com/topic/123',
        ];
    }

    public function getDefaultSubject(string $locale = 'tr'): string
    {
        return __('mail.notification_subject', ['app_name' => '{{ app_name }}'], $locale);
    }

    public function getDefaultPreheader(string $locale = 'tr'): ?string
    {
        return '{{ title }}';
    }

    public function getDefaultDocument(string $locale = 'tr'): array
    {
        return [
            [
                'id' => 'block_heading_1',
                'type' => 'heading',
                'props' => [
                    'text' => '{{ title }}',
                    'level' => 'h2',
                    'align' => 'left',
                ],
            ],
            [
                'id' => 'block_text_1',
                'type' => 'rich_text',
                'props' => [
                    'content' => '<p>{{ message }}</p>',
                ],
            ],
            [
                'id' => 'block_button_1',
                'type' => 'button',
                'props' => [
                    'text' => __('mail_templates.variables.action_url', [], $locale),
                    'url' => '{{ action_url }}',
                    'variant' => 'primary',
                    'align' => 'left',
                ],
            ],
        ];
    }
}
