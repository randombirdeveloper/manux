<?php

declare(strict_types=1);

namespace App\Mail\Domain\Blocks;

use App\Mail\Domain\ValueObjects\MailContext;

final class ImageBlock extends AbstractMailBlock
{
    public function getType(): string
    {
        return 'image';
    }

    public function getLabel(): string
    {
        return __('mail_templates.blocks.image.name');
    }

    public function getDescription(): string
    {
        return __('mail_templates.blocks.image.description');
    }

    public function getIcon(): string
    {
        return 'fa-image';
    }

    public function getFieldSchema(): array
    {
        return [
            'url' => [
                'type' => 'image',
                'label' => __('mail_templates.blocks.image.url'),
                'required' => true,
                'default' => '',
            ],
            'alt' => [
                'type' => 'text',
                'label' => __('mail_templates.blocks.image.alt'),
                'default' => '',
            ],
            'width' => [
                'type' => 'text',
                'label' => __('mail_templates.blocks.image.width'),
                'default' => '100%',
            ],
            'align' => [
                'type' => 'select',
                'label' => __('mail_templates.blocks.image.align'),
                'options' => [
                    'left' => 'Sol',
                    'center' => 'Orta',
                    'right' => 'Sağ',
                ],
                'default' => 'center',
            ],
            'link_url' => [
                'type' => 'text',
                'label' => __('mail_templates.blocks.image.link_url'),
                'default' => '',
            ],
        ];
    }

    public function getDefaultProps(): array
    {
        return [
            'url' => '',
            'alt' => '',
            'width' => '100%',
            'align' => 'center',
            'link_url' => '',
        ];
    }

    public function render(array $props, MailContext $context): string
    {
        $rawUrl = (string)($props['url'] ?? '');
        if ($rawUrl === '') {
            return '';
        }

        $url = $this->escape($this->sanitizeUrl($context->interpolate($rawUrl)));
        $alt = $this->escape($context->interpolate((string)($props['alt'] ?? '')));
        $width = $this->escape((string)($props['width'] ?? '100%'));
        $align = (string)($props['align'] ?? 'center');
        $rawLink = (string)($props['link_url'] ?? '');

        $imgHtml = "<img src=\"{$url}\" alt=\"{$alt}\" style=\"width: {$width}; max-width: 100%; height: auto; display: block; border: 0; border-radius: 6px;\">";

        if ($rawLink !== '') {
            $linkUrl = $this->escape($this->sanitizeUrl($context->interpolate($rawLink)));
            $imgHtml = "<a href=\"{$linkUrl}\" target=\"_blank\" style=\"display: inline-block; text-decoration: none;\">{$imgHtml}</a>";
        }

        return <<<HTML
<div style="text-align: {$align}; margin-bottom: 20px;">
    {$imgHtml}
</div>
HTML;
    }

    public function renderPlainText(array $props, MailContext $context): string
    {
        $rawUrl = (string)($props['url'] ?? '');
        if ($rawUrl === '') {
            return '';
        }

        $url = $context->interpolate($rawUrl);
        $alt = $context->interpolate((string)($props['alt'] ?? ''));

        return $alt !== '' ? "[{$alt}: {$url}]\n\n" : "[{$url}]\n\n";
    }
}
