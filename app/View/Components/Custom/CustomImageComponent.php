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
        $alt = $this->sanitize((string)($p['alt'] ?? ''));
        $caption = $this->sanitize((string)($p['caption'] ?? ''));
        $linkUrl = filter_var((string)($p['link_url'] ?? ''), FILTER_VALIDATE_URL) ? (string)$p['link_url'] : '';

        $widthClass = match ($p['width'] ?? 'full') {
            '3/4' => 'max-w-3xl',
            '1/2' => 'max-w-xl',
            '1/3' => 'max-w-md',
            default => 'w-full',
        };

        if ($src === '') {
            return "<div class='border-2 border-dashed border-border rounded-xl p-8 text-center text-text-muted mb-4 bg-surface/50'>"
                . "<i class='fa-regular fa-image text-3xl mb-2 block text-primary/60'></i>"
                . "<span class='text-xs'>{$alt}</span>"
                . "</div>";
        }

        $safeSrc = $this->sanitize($src);
        $imgTag = "<img src='{$safeSrc}' alt='{$alt}' class='rounded-xl w-full h-auto object-cover shadow-sm' loading='lazy' decoding='async' />";

        if ($linkUrl !== '') {
            $imgTag = "<a href='{$this->sanitize($linkUrl)}' class='block'>{$imgTag}</a>";
        }

        $captionHtml = $caption !== ''
            ? "<figcaption class='text-xs text-text-muted text-center mt-2'>{$caption}</figcaption>"
            : '';

        return "<figure class='mx-auto mb-4 {$widthClass}'>{$imgTag}{$captionHtml}</figure>";
    }
}
