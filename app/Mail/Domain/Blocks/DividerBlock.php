<?php

declare(strict_types=1);

namespace App\Mail\Domain\Blocks;

use App\Mail\Domain\ValueObjects\MailContext;

final class DividerBlock extends AbstractMailBlock
{
    public function getType(): string
    {
        return 'divider';
    }

    public function getLabel(): string
    {
        return __('mail_templates.blocks.divider.name');
    }

    public function getDescription(): string
    {
        return __('mail_templates.blocks.divider.description');
    }

    public function getIcon(): string
    {
        return 'fa-minus';
    }

    public function getFieldSchema(): array
    {
        return [
            'style' => [
                'type' => 'select',
                'label' => __('mail_templates.blocks.divider.style'),
                'options' => [
                    'solid' => 'Düz (Solid)',
                    'dashed' => 'Kesikli (Dashed)',
                    'dotted' => 'Noktalı (Dotted)',
                ],
                'default' => 'solid',
            ],
            'margin' => [
                'type' => 'select',
                'label' => __('mail_templates.blocks.divider.margin'),
                'options' => [
                    'sm' => 'Küçük (12px)',
                    'md' => 'Orta (20px)',
                    'lg' => 'Büyük (32px)',
                ],
                'default' => 'md',
            ],
        ];
    }

    public function getDefaultProps(): array
    {
        return [
            'style' => 'solid',
            'margin' => 'md',
        ];
    }

    public function render(array $props, MailContext $context): string
    {
        $style = (string)($props['style'] ?? 'solid');
        $margin = (string)($props['margin'] ?? 'md');
        $border = $this->escape($context->branding->borderColor);

        $spacing = match ($margin) {
            'sm' => '12px',
            'lg' => '32px',
            default => '20px',
        };

        return <<<HTML
<table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin: {$spacing} 0;">
    <tr>
        <td style="border-top: 1px {$style} {$border}; height: 1px; line-height: 1px; font-size: 1px;">&nbsp;</td>
    </tr>
</table>
HTML;
    }

    public function renderPlainText(array $props, MailContext $context): string
    {
        return "----------------------------------------\n\n";
    }
}
