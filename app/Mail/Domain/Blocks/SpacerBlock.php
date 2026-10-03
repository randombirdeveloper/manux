<?php

declare(strict_types=1);

namespace App\Mail\Domain\Blocks;

use App\Mail\Domain\ValueObjects\MailContext;

final class SpacerBlock extends AbstractMailBlock
{
    public function getType(): string
    {
        return 'spacer';
    }

    public function getLabel(): string
    {
        return __('mail_templates.blocks.spacer.name');
    }

    public function getDescription(): string
    {
        return __('mail_templates.blocks.spacer.description');
    }

    public function getIcon(): string
    {
        return 'fa-arrows-up-down';
    }

    public function getFieldSchema(): array
    {
        return [
            'height' => [
                'type' => 'number',
                'label' => __('mail_templates.blocks.spacer.height'),
                'required' => true,
                'default' => 24,
            ],
        ];
    }

    public function getDefaultProps(): array
    {
        return [
            'height' => 24,
        ];
    }

    public function render(array $props, MailContext $context): string
    {
        $height = max(4, min(120, (int)($props['height'] ?? 24)));

        return <<<HTML
<table border="0" cellpadding="0" cellspacing="0" width="100%">
    <tr>
        <td height="{$height}" style="font-size: 1px; line-height: {$height}px; height: {$height}px;">&nbsp;</td>
    </tr>
</table>
HTML;
    }

    public function renderPlainText(array $props, MailContext $context): string
    {
        return "\n";
    }
}
