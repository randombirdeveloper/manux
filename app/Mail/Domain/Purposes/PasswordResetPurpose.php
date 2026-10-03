<?php

declare(strict_types=1);

namespace App\Mail\Domain\Purposes;

final class PasswordResetPurpose extends AbstractMailPurpose
{
    public function getIdentifier(): string
    {
        return 'password_reset';
    }

    public function getName(): string
    {
        return __('mail_templates.purposes.password_reset.name');
    }

    public function getDescription(): string
    {
        return __('mail_templates.purposes.password_reset.description');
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
            'reset_url' => __('mail_templates.variables.reset_url'),
            'action_url' => __('mail_templates.variables.action_url'),
        ];
    }

    public function getSampleData(string $locale = 'tr'): array
    {
        return [
            'username' => 'DemoKullanici',
            'app_name' => defined('APP_NAME') ? APP_NAME : 'Forum',
            'reset_url' => 'https://example.com/reset-password?token=sample_token_123',
            'action_url' => 'https://example.com/reset-password?token=sample_token_123',
        ];
    }

    public function getRequiredBlockTypes(): array
    {
        return ['button'];
    }

    public function getDefaultSubject(string $locale = 'tr'): string
    {
        return __('mail.password_reset_subject', ['app_name' => '{{ app_name }}'], $locale);
    }

    public function getDefaultPreheader(string $locale = 'tr'): ?string
    {
        return __('mail.password_reset_body', ['url' => ''], $locale);
    }

    public function getDefaultDocument(string $locale = 'tr'): array
    {
        return [
            [
                'id' => 'block_heading_1',
                'type' => 'heading',
                'props' => [
                    'text' => __('mail.password_reset_subject', ['app_name' => '{{ app_name }}'], $locale),
                    'level' => 'h1',
                    'align' => 'center',
                ],
            ],
            [
                'id' => 'block_text_1',
                'type' => 'rich_text',
                'props' => [
                    'content' => '<p>' . __('mail.password_reset_body', ['url' => ''], $locale) . '</p>',
                ],
            ],
            [
                'id' => 'block_button_1',
                'type' => 'button',
                'props' => [
                    'text' => __('mail_templates.purposes.password_reset.name', [], $locale),
                    'url' => '{{ reset_url }}',
                    'variant' => 'primary',
                    'align' => 'center',
                ],
            ],
        ];
    }
}
