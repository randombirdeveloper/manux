<?php

declare(strict_types=1);

namespace App\View\Components\Custom;

use App\View\Components\AbstractComponent;

class CustomImageComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'custom-image';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'fa-image';
    }

    public function getDefaultProps(): array
    {
        return [
            'src' => '',
            'alt' => function_exists('__') ? (string)__('custom_components.image_alt') : 'Image',
            'caption' => '',
            'width' => 'full',
            'link_url' => '',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'src' => 'text',
            'alt' => 'text',
            'caption' => 'text',
            'width' => 'select:full,3/4,1/2,1/3',
            'link_url' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $src = (string)($p['src'] ?? '');
        $linkUrl = filter_var((string)($p['link_url'] ?? ''), FILTER_VALIDATE_URL) ? (string)$p['link_url'] : '';

        $widthClass = match ($p['width'] ?? 'full') {
            '3/4' => 'max-w-3xl',
            '1/2' => 'max-w-xl',
            '1/3' => 'max-w-md',
            default => 'w-full',
        };

        return $this->renderView('theme.default.block.custom.image', [
            'safeSrc' => $src !== '' ? $this->sanitize($src) : '',
            'alt' => $this->sanitize((string)($p['alt'] ?? '')),
            'caption' => $this->sanitize((string)($p['caption'] ?? '')),
            'linkUrl' => $linkUrl !== '' ? $this->sanitize($linkUrl) : '',
            'widthClass' => $widthClass,
        ]);
    }
}
