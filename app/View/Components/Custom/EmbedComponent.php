<?php

declare(strict_types=1);

namespace App\View\Components\Custom;

use App\View\Components\AbstractComponent;

class EmbedComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'custom-embed';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'fa-code';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => function_exists('__') ? (string)__('custom_components.embed_title') : 'Embedded Frame',
            'url' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
            'aspect' => '16/9',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'url' => 'text',
            'aspect' => 'select:16/9,4/3,1/1',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $aspect = (string)($p['aspect'] ?? '16/9');

        $aspectClass = match ($aspect) {
            '4/3' => 'aspect-[4/3]',
            '1/1' => 'aspect-square',
            default => 'aspect-video',
        };

        return $this->renderView('theme.default.block.custom.embed', [
            'title' => $this->sanitize((string)($p['title'] ?? 'Embedded Content')),
            'url' => $this->sanitizeUrl((string)($p['url'] ?? '')),
            'aspectClass' => $aspectClass,
        ]);
    }
}
