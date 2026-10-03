<?php

declare(strict_types=1);

namespace App\Mail\Domain\Blocks;

use App\Mail\Domain\ValueObjects\MailContext;

final class ContentListBlock extends AbstractMailBlock
{
    public function getType(): string
    {
        return 'content_list';
    }

    public function getLabel(): string
    {
        return __('mail_templates.blocks.content_list.name');
    }

    public function getDescription(): string
    {
        return __('mail_templates.blocks.content_list.description');
    }

    public function getIcon(): string
    {
        return 'fa-list-ul';
    }

    public function getFieldSchema(): array
    {
        return [
            'items' => [
                'type' => 'repeater',
                'label' => __('mail_templates.blocks.content_list.items'),
                'fields' => [
                    'title' => [
                        'type' => 'text',
                        'label' => __('mail_templates.blocks.content_list.item_title'),
                    ],
                    'description' => [
                        'type' => 'text',
                        'label' => __('mail_templates.blocks.content_list.item_description'),
                    ],
                    'url' => [
                        'type' => 'text',
                        'label' => __('mail_templates.blocks.content_list.item_url'),
                    ],
                    'badge' => [
                        'type' => 'text',
                        'label' => __('mail_templates.blocks.content_list.item_badge'),
                    ],
                ],
                'default' => [],
            ],
        ];
    }

    public function getDefaultProps(): array
    {
        return [
            'items' => [
                [
                    'title' => 'Öne Çıkan Başlık',
                    'description' => 'İçerik maddesi hakkında kısa açıklama metni.',
                    'url' => '#',
                    'badge' => 'Yeni',
                ],
            ],
        ];
    }

    public function render(array $props, MailContext $context): string
    {
        $items = is_array($props['items'] ?? null) ? $props['items'] : [];
        if (empty($items)) {
            return '';
        }

        $branding = $context->branding;
        $textColor = $this->escape($branding->textColor);
        $textMuted = $this->escape($branding->textMutedColor);
        $borderColor = $this->escape($branding->borderColor);
        $primaryColor = $this->escape($branding->primaryColor);

        $html = '<table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin: 16px 0;">';

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $title = $this->escape($context->interpolate((string)($item['title'] ?? '')));
            $desc = $this->escape($context->interpolate((string)($item['description'] ?? '')));
            $rawUrl = (string)($item['url'] ?? '');
            $badge = $this->escape($context->interpolate((string)($item['badge'] ?? '')));

            $badgeHtml = $badge !== ''
                ? "<span style=\"display: inline-block; font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 4px; background-color: {$primaryColor}; color: #FFFFFF; vertical-align: middle; margin-left: 6px;\">{$badge}</span>"
                : '';

            $titleContent = $rawUrl !== ''
                ? "<a href=\"{$this->escape($this->sanitizeUrl($context->interpolate($rawUrl)))}\" target=\"_blank\" style=\"color: {$primaryColor}; text-decoration: none; font-weight: 600; font-size: 16px;\">{$title}</a>{$badgeHtml}"
                : "<span style=\"color: {$textColor}; font-weight: 600; font-size: 16px;\">{$title}</span>{$badgeHtml}";

            $descHtml = $desc !== ''
                ? "<div style=\"font-size: 14px; color: {$textMuted}; margin-top: 4px; line-height: 1.5;\">{$desc}</div>"
                : '';

            $html .= <<<HTML
<tr>
    <td style="padding: 12px 0; border-bottom: 1px solid {$borderColor};">
        <div>{$titleContent}</div>
        {$descHtml}
    </td>
</tr>
HTML;
        }

        $html .= '</table>';

        return $html;
    }

    public function renderPlainText(array $props, MailContext $context): string
    {
        $items = is_array($props['items'] ?? null) ? $props['items'] : [];
        if (empty($items)) {
            return '';
        }

        $out = '';
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $title = $context->interpolate((string)($item['title'] ?? ''));
            $desc = $context->interpolate((string)($item['description'] ?? ''));
            $url = $context->interpolate((string)($item['url'] ?? ''));
            $badge = $context->interpolate((string)($item['badge'] ?? ''));

            $badgeStr = $badge !== '' ? " [{$badge}]" : '';
            $out .= "* {$title}{$badgeStr}\n";
            if ($desc !== '') {
                $out .= "  {$desc}\n";
            }
            if ($url !== '') {
                $out .= "  {$url}\n";
            }
            $out .= "\n";
        }

        return $out;
    }
}
