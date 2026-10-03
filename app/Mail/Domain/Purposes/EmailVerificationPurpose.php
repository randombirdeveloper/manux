<?php

declare(strict_types=1);

namespace App\Mail\Domain\Purposes;

final class EmailVerificationPurpose extends AbstractMailPurpose
{
    public function getIdentifier(): string
    {
        return 'email_verification';
    }

    public function getName(): string
    {
        return __('mail_templates.purposes.email_verification.name');
    }

    public function getDescription(): string
    {
        return __('mail_templates.purposes.email_verification.description');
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
            'verification_url' => __('mail_templates.variables.verification_url'),
            'action_url' => __('mail_templates.variables.action_url'),
        ];
    }

    public function getSampleData(string $locale = 'tr'): array
    {
        return [
            'username' => 'DemoKullanici',
            'app_name' => defined('APP_NAME') ? APP_NAME : 'Forum',
            'verification_url' => 'https://example.com/verify-email/sample_token_456',
            'action_url' => 'https://example.com/verify-email/sample_token_456',
        ];
    }

    public function getRequiredBlockTypes(): array
    {
        return ['button'];
    }

    public function getDefaultSubject(string $locale = 'tr'): string
    {
        return __('mail.verification_subject', ['app_name' => '{{ app_name }}'], $locale);
    }

    public function getDefaultPreheader(string $locale = 'tr'): ?string
    {
        return __('mail.verification_body', ['app_name' => '{{ app_name }}'], $locale);
    }

    public function getDefaultDocument(string $locale = 'tr'): array
    {
        return [
            [
                'id' => 'block_heading_1',
                'type' => 'heading',
                'props' => [
                    'text' => __('mail.verification_subject', ['app_name' => '{{ app_name }}'], $locale),
                    'level' => 'h1',
                    'align' => 'center',
                ],
            ],
            [
                'id' => 'block_text_1',
                'type' => 'rich_text',
                'props' => [
                    'content' => '<p>' . __('mail.verification_body', ['app_name' => '{{ app_name }}'], $locale) . '</p>',
                ],
            ],
            [
                'id' => 'block_button_1',
                'type' => 'button',
                'props' => [
                    'text' => __('mail_templates.purposes.email_verification.name', [], $locale),
                    'url' => '{{ verification_url }}',
                    'variant' => 'primary',
                    'align' => 'center',
                ],
            ],
        ];
    }
}
