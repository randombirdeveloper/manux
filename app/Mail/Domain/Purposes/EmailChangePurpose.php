<?php

declare(strict_types=1);

namespace App\Mail\Domain\Purposes;

final class EmailChangePurpose extends AbstractMailPurpose
{
    public function getIdentifier(): string
    {
        return 'email_change';
    }

    public function getName(): string
    {
        return __('mail_templates.purposes.email_change.name');
    }

    public function getDescription(): string
    {
        return __('mail_templates.purposes.email_change.description');
    }

    public function getDefaultLayoutId(): string
    {
        return 'card';
    }

    public function getAvailableVariables(): array
    {
        return [
            'username' => __('mail_templates.variables.username'),
            'app_name' => __('mail_templates.variables.app_name'),
            'confirm_url' => __('mail_templates.variables.confirm_url'),
            'action_url' => __('mail_templates.variables.action_url'),
            'new_email' => __('mail_templates.variables.new_email'),
        ];
    }

    public function getSampleData(string $locale = 'tr'): array
    {
        return [
            'username' => 'DemoKullanici',
            'app_name' => defined('APP_NAME') ? APP_NAME : 'Forum',
            'confirm_url' => 'https://example.com/user/email-change/confirm/sample_token_789',
            'action_url' => 'https://example.com/user/email-change/confirm/sample_token_789',
            'new_email' => 'yeni@example.com',
        ];
    }

    public function getRequiredBlockTypes(): array
    {
        return ['button'];
    }

    public function getDefaultSubject(string $locale = 'tr'): string
    {
        return __('mail.email_change_subject', ['app_name' => '{{ app_name }}'], $locale);
    }

    public function getDefaultPreheader(string $locale = 'tr'): ?string
    {
        return __('mail.email_change_body', ['username' => '{{ username }}', 'app_name' => '{{ app_name }}', 'url' => ''], $locale);
    }

    public function getDefaultDocument(string $locale = 'tr'): array
    {
        return [
            [
                'id' => 'block_heading_1',
                'type' => 'heading',
                'props' => [
                    'text' => __('mail.email_change_subject', ['app_name' => '{{ app_name }}'], $locale),
                    'level' => 'h1',
                    'align' => 'center',
                ],
            ],
            [
                'id' => 'block_text_1',
                'type' => 'rich_text',
                'props' => [
                    'content' => '<p>' . __('mail.email_change_body', ['username' => '{{ username }}', 'app_name' => '{{ app_name }}', 'url' => ''], $locale) . '</p>',
                ],
            ],
            [
                'id' => 'block_button_1',
                'type' => 'button',
                'props' => [
                    'text' => __('mail_templates.purposes.email_change.name', [], $locale),
                    'url' => '{{ confirm_url }}',
                    'variant' => 'primary',
                    'align' => 'center',
                ],
            ],
        ];
    }
}
