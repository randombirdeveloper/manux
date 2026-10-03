<?php

declare(strict_types=1);

namespace App\Mail\Domain\Purposes;

final class NewsletterPurpose extends AbstractMailPurpose
{
    public function getIdentifier(): string
    {
        return 'newsletter';
    }

    public function getName(): string
    {
        return __('mail_templates.purposes.newsletter.name');
    }

    public function getDescription(): string
    {
        return __('mail_templates.purposes.newsletter.description');
    }

    public function getDefaultLayoutId(): string
    {
        return 'newsletter';
    }

    public function getAvailableVariables(): array
    {
        return [
            'app_name' => __('mail_templates.variables.app_name'),
            'title' => __('mail_templates.variables.title'),
            'content' => __('mail_templates.variables.content'),
            'unsubscribe_url' => __('mail_templates.variables.unsubscribe_url'),
        ];
    }

    public function getSampleData(string $locale = 'tr'): array
    {
        return [
            'app_name' => defined('APP_NAME') ? APP_NAME : 'Forum',
            'title' => __('mail_templates.purposes.newsletter.sample_title', [], $locale),
            'content' => __('mail_templates.purposes.newsletter.sample_content', [], $locale),
            'unsubscribe_url' => 'https://example.com/api/v1/newsletter/unsubscribe/sample_unsub_token',
        ];
    }

    public function getDefaultSubject(string $locale = 'tr'): string
    {
        return __('mail_templates.purposes.newsletter.default_subject', ['app_name' => '{{ app_name }}', 'title' => '{{ title }}'], $locale);
    }

    public function getDefaultPreheader(string $locale = 'tr'): ?string
    {
        return __('mail_templates.purposes.newsletter.default_preheader', [], $locale);
    }

    public function getDefaultDocument(string $locale = 'tr'): array
    {
        return [
            [
                'id' => 'block_heading_1',
                'type' => 'heading',
                'props' => [
                    'text' => '{{ title }}',
                    'level' => 'h1',
                    'align' => 'left',
                ],
            ],
            [
                'id' => 'block_text_1',
                'type' => 'rich_text',
                'props' => [
                    'content' => '{{ content }}',
                ],
            ],
            [
                'id' => 'block_divider_1',
                'type' => 'divider',
                'props' => [
                    'style' => 'solid',
                    'margin' => 'md',
                ],
            ],
            [
                'id' => 'block_list_1',
                'type' => 'content_list',
                'props' => [
                    'items' => [
                        [
                            'title' => __('mail_templates.purposes.newsletter.sample_item_1_title', [], $locale),
                            'description' => __('mail_templates.purposes.newsletter.sample_item_1_desc', [], $locale),
                            'url' => '{{ forum_url }}',
                            'badge' => __('mail_templates.purposes.newsletter.sample_item_1_badge', [], $locale),
                        ],
                        [
                            'title' => __('mail_templates.purposes.newsletter.sample_item_2_title', [], $locale),
                            'description' => __('mail_templates.purposes.newsletter.sample_item_2_desc', [], $locale),
                            'url' => '{{ forum_url }}',
                            'badge' => __('mail_templates.purposes.newsletter.sample_item_2_badge', [], $locale),
                        ],
                    ],
                ],
            ],
        ];
    }
}
