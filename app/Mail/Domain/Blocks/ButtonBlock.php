<?php

declare(strict_types=1);

namespace App\Mail\Domain\Blocks;

use App\Mail\Domain\ValueObjects\MailContext;

final class ButtonBlock extends AbstractMailBlock
{
    public function getType(): string
    {
        return 'button';
    }

    public function getLabel(): string
    {
        return __('mail_templates.blocks.button.name');
    }

    public function getDescription(): string
    {
        return __('mail_templates.blocks.button.description');
    }

    public function getIcon(): string
    {
        return 'fa-square-check';
    }

    public function getFieldSchema(): array
    {
        return [
            'text' => [
                'type' => 'text',
                'label' => __('mail_templates.blocks.button.text'),
                'required' => true,
                'default' => 'İşlemi Tamamla',
            ],
            'url' => [
                'type' => 'text',
                'label' => __('mail_templates.blocks.button.url'),
                'required' => true,
                'default' => '{{ action_url }}',
            ],
            'variant' => [
                'type' => 'select',
                'label' => __('mail_templates.blocks.button.variant'),
                'options' => [
                    'primary' => 'Vurgu Rengi (Primary)',
                    'secondary' => 'İkincil / Yüzey',
                    'outline' => 'Kenarlık (Outline)',
                ],
                'default' => 'primary',
            ],
            'align' => [
                'type' => 'select',
                'label' => __('mail_templates.blocks.button.align'),
                'options' => [
                    'left' => 'Sol',
                    'center' => 'Orta',
                    'right' => 'Sağ',
                ],
                'default' => 'center',
            ],
        ];
    }

    public function getDefaultProps(): array
    {
        return [
            'text' => 'İşlemi Tamamla',
            'url' => '{{ action_url }}',
            'variant' => 'primary',
            'align' => 'center',
        ];
    }

    public function render(array $props, MailContext $context): string
    {
        $rawText = (string)($props['text'] ?? 'İşlemi Tamamla');
        $rawUrl = (string)($props['url'] ?? '#');
        $text = $this->escape($context->interpolate($rawText));
        $url = $this->escape($this->sanitizeUrl($context->interpolate($rawUrl)));
        $variant = (string)($props['variant'] ?? 'primary');
        $align = (string)($props['align'] ?? 'center');

        $branding = $context->branding;
        $primary = htmlspecialchars($branding->primaryColor, ENT_QUOTES, 'UTF-8');
        $border = htmlspecialchars($branding->borderColor, ENT_QUOTES, 'UTF-8');
        $surface = htmlspecialchars($branding->surfaceColor, ENT_QUOTES, 'UTF-8');
        $textColor = htmlspecialchars($branding->textColor, ENT_QUOTES, 'UTF-8');

        $bgColor = match ($variant) {
            'secondary' => $surface,
            'outline' => 'transparent',
            default => $primary,
        };

        $fontColor = match ($variant) {
            'secondary' => $textColor,
            'outline' => $primary,
            default => '#FFFFFF',
        };

        $borderStyle = match ($variant) {
            'secondary' => "1px solid {$border}",
            'outline' => "2px solid {$primary}",
            default => "1px solid {$primary}",
        };

        return <<<HTML
<table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin: 24px 0;">
    <tr>
        <td align="{$align}">
            <a href="{$url}" target="_blank" style="background-color: {$bgColor}; border: {$borderStyle}; border-radius: 6px; color: {$fontColor}; display: inline-block; font-size: 15px; font-weight: 600; line-height: 44px; text-align: center; text-decoration: none; width: auto; min-width: 180px; padding: 0 24px; -webkit-text-size-adjust: none;">
                {$text}
            </a>
        </td>
    </tr>
</table>
HTML;
    }

    public function renderPlainText(array $props, MailContext $context): string
    {
        $rawText = (string)($props['text'] ?? 'İşlemi Tamamla');
        $rawUrl = (string)($props['url'] ?? '#');
        $text = $context->interpolate($rawText);
        $url = $context->interpolate($rawUrl);

        return "=> {$text}: {$url}\n\n";
    }
}
