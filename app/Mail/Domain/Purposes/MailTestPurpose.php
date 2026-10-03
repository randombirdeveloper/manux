<?php

declare(strict_types=1);

namespace App\Mail\Domain\Purposes;

final class MailTestPurpose extends AbstractMailPurpose
{
    public function getIdentifier(): string
    {
        return 'mail_test';
    }

    public function getName(): string
    {
        return __('mail_templates.purposes.mail_test.name');
    }

    public function getDescription(): string
    {
        return __('mail_templates.purposes.mail_test.description');
    }

    public function getDefaultLayoutId(): string
    {
        return 'minimal';
    }

    public function getAvailableVariables(): array
    {
        return [
            'app_name' => __('mail_templates.variables.app_name'),
            'subject' => __('mail_templates.subject'),
            'message' => __('mail_templates.variables.message'),
            'test_time' => __('mail_templates.variables.test_time'),
            'recipient' => __('mail_templates.variables.recipient'),
        ];
    }

    public function getSampleData(string $locale = 'tr'): array
    {
        return [
            'app_name' => defined('APP_NAME') ? APP_NAME : 'Forum',
            'subject' => __('mail_templates.purposes.mail_test.sample_subject', [], $locale),
            'message' => __('mail_templates.purposes.mail_test.sample_message', [], $locale),
            'test_time' => date('Y-m-d H:i:s'),
            'recipient' => 'test@example.com',
        ];
    }

    public function getDefaultSubject(string $locale = 'tr'): string
    {
        return __('mail_templates.purposes.mail_test.default_subject', ['app_name' => '{{ app_name }}', 'subject' => '{{ subject }}'], $locale);
    }

    public function getDefaultPreheader(string $locale = 'tr'): ?string
    {
        return __('mail_templates.purposes.mail_test.default_preheader', [], $locale);
    }

    public function getDefaultDocument(string $locale = 'tr'): array
    {
        return [
            [
                'id' => 'block_heading_1',
                'type' => 'heading',
                'props' => [
                    'text' => '{{ subject }}',
                    'level' => 'h1',
                    'align' => 'left',
                ],
            ],
            [
                'id' => 'block_text_1',
                'type' => 'rich_text',
                'props' => [
                    'content' => '<p>{{ message }}</p><p><small>{{ test_time }}</small></p>',
                ],
            ],
        ];
    }
}
