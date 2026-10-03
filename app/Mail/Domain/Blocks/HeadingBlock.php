<?php

declare(strict_types=1);

namespace App\Mail\Domain\Blocks;

use App\Mail\Domain\ValueObjects\MailContext;

final class HeadingBlock extends AbstractMailBlock
{
    public function getType(): string
    {
        return 'heading';
    }

    public function getLabel(): string
    {
        return __('mail_templates.blocks.heading.name');
    }

    public function getDescription(): string
    {
        return __('mail_templates.blocks.heading.description');
    }

    public function getIcon(): string
    {
        return 'fa-heading';
    }

    public function getFieldSchema(): array
    {
        return [
            'text' => [
                'type' => 'text',
                'label' => __('mail_templates.blocks.heading.text'),
                'required' => true,
                'default' => 'E-posta Başlığı',
            ],
            'level' => [
                'type' => 'select',
                'label' => __('mail_templates.blocks.heading.level'),
                'options' => [
                    'h1' => 'H1 (24px)',
                    'h2' => 'H2 (20px)',
                    'h3' => 'H3 (17px)',
                ],
                'default' => 'h1',
            ],
            'align' => [
                'type' => 'select',
                'label' => __('mail_templates.blocks.heading.align'),
                'options' => [
                    'left' => 'Sol',
                    'center' => 'Orta',
                    'right' => 'Sağ',
                ],
                'default' => 'left',
            ],
        ];
    }

    public function getDefaultProps(): array
    {
        return [
            'text' => 'E-posta Başlığı',
            'level' => 'h1',
            'align' => 'left',
        ];
    }

    public function render(array $props, MailContext $context): string
    {
        $rawText = (string)($props['text'] ?? '');
        $text = $this->escape($context->interpolate($rawText));
        $level = (string)($props['level'] ?? 'h1');
        $align = (string)($props['align'] ?? 'left');
        $color = $this->escape($context->branding->textColor);

        $size = match ($level) {
            'h3' => '17px',
            'h2' => '20px',
            default => '24px',
        };

        $weight = match ($level) {
            'h3' => '600',
            default => '700',
        };

        return <<<HTML
<div style="text-align: {$align}; margin-bottom: 16px;">
    <span style="font-size: {$size}; font-weight: {$weight}; color: {$color}; line-height: 1.3; letter-spacing: -0.01em; display: block;">
        {$text}
    </span>
</div>
HTML;
    }

    public function renderPlainText(array $props, MailContext $context): string
    {
        $rawText = (string)($props['text'] ?? '');
        $text = $context->interpolate($rawText);
        $underline = str_repeat('=', max(4, mb_strlen($text, 'UTF-8')));

        return "{$text}\n{$underline}\n\n";
    }
}
