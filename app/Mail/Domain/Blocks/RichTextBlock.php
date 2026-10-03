<?php

declare(strict_types=1);

namespace App\Mail\Domain\Blocks;

use App\Mail\Domain\ValueObjects\MailContext;

final class RichTextBlock extends AbstractMailBlock
{
    public function getType(): string
    {
        return 'rich_text';
    }

    public function getLabel(): string
    {
        return __('mail_templates.blocks.rich_text.name');
    }

    public function getDescription(): string
    {
        return __('mail_templates.blocks.rich_text.description');
    }

    public function getIcon(): string
    {
        return 'fa-paragraph';
    }

    public function getFieldSchema(): array
    {
        return [
            'content' => [
                'type' => 'rich_text',
                'label' => __('mail_templates.blocks.rich_text.content'),
                'required' => true,
                'default' => '<p>E-posta metin içeriği buraya gelecektir.</p>',
            ],
        ];
    }

    public function getDefaultProps(): array
    {
        return [
            'content' => '<p>E-posta metin içeriği buraya gelecektir.</p>',
        ];
    }

    public function render(array $props, MailContext $context): string
    {
        $rawHtml = (string)($props['content'] ?? '');
        $interpolated = $context->interpolate($rawHtml);
        $sanitized = $this->sanitizeHtml($interpolated);
        $textColor = $this->escape($context->branding->textColor);
        $linkColor = $this->escape($context->branding->primaryColor);

        return <<<HTML
<div class="mail-rich-text" style="color: {$textColor}; font-size: 15px; line-height: 1.65; margin-bottom: 16px;">
    {$sanitized}
</div>
HTML;
    }

    public function renderPlainText(array $props, MailContext $context): string
    {
        $rawHtml = (string)($props['content'] ?? '');
        $interpolated = $context->interpolate($rawHtml);
        $withBreaks = preg_replace('/<\s*br\s*\/?>/i', "\n", $interpolated);
        $withParagraphs = preg_replace('/<\s*\/\s*p\s*>/i', "\n\n", (string)$withBreaks);
        $plain = strip_tags((string)$withParagraphs);

        return trim(html_entity_decode($plain, ENT_QUOTES, 'UTF-8')) . "\n\n";
    }
}
