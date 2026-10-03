<?php

declare(strict_types=1);

namespace App\Mail\Domain\Purposes;

final class DigestPurpose extends AbstractMailPurpose
{
    public function getIdentifier(): string
    {
        return 'digest';
    }

    public function getName(): string
    {
        return __('mail_templates.purposes.digest.name');
    }

    public function getDescription(): string
    {
        return __('mail_templates.purposes.digest.description');
    }

    public function getDefaultLayoutId(): string
    {
        return 'corporate';
    }

    public function getAvailableVariables(): array
    {
        return [
            'app_name' => __('mail_templates.variables.app_name'),
            'frequency' => __('mail_templates.variables.frequency'),
            'notifications_count' => __('mail_templates.variables.notifications_count'),
            'threads_count' => __('mail_templates.variables.threads_count'),
            'summary_html' => __('mail_templates.variables.summary_html'),
            'forum_url' => __('mail_templates.variables.forum_url'),
        ];
    }

    public function getSampleData(string $locale = 'tr'): array
    {
        return [
            'app_name' => defined('APP_NAME') ? APP_NAME : 'Forum',
            'frequency' => __('mail_templates.purposes.digest.sample_frequency', [], $locale),
            'notifications_count' => 5,
            'threads_count' => 8,
            'summary_html' => __('mail_templates.purposes.digest.sample_summary', [], $locale),
            'forum_url' => 'https://example.com',
        ];
    }

    public function getDefaultSubject(string $locale = 'tr'): string
    {
        return __('mail_templates.purposes.digest.default_subject', ['app_name' => '{{ app_name }}', 'frequency' => '{{ frequency }}'], $locale);
    }

    public function getDefaultPreheader(string $locale = 'tr'): ?string
    {
        return __('mail_templates.purposes.digest.default_preheader', [], $locale);
    }

    public function getDefaultDocument(string $locale = 'tr'): array
    {
        return [
            [
                'id' => 'block_heading_1',
                'type' => 'heading',
                'props' => [
                    'text' => __('mail_templates.purposes.digest.default_heading', ['frequency' => '{{ frequency }}'], $locale),
                    'level' => 'h1',
                    'align' => 'left',
                ],
            ],
            [
                'id' => 'block_text_1',
                'type' => 'rich_text',
                'props' => [
                    'content' => '{{ summary_html }}',
                ],
            ],
            [
                'id' => 'block_button_1',
                'type' => 'button',
                'props' => [
                    'text' => __('mail_templates.purposes.digest.default_button', [], $locale),
                    'url' => '{{ forum_url }}',
                    'variant' => 'primary',
                    'align' => 'left',
                ],
            ],
        ];
    }
}
