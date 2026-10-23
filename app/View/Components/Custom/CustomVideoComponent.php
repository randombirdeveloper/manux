<?php

declare(strict_types=1);

namespace App\View\Components\Custom;

use App\View\Components\AbstractComponent;

class CustomVideoComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'custom-video';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'fa-video';
    }

    public function getDefaultProps(): array
    {
        return [
            'src' => '',
            'poster' => '',
            'caption' => function_exists('__') ? (string)__('custom_components.video_caption') : '',
            'autoplay' => false,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'src' => 'text',
            'poster' => 'text',
            'caption' => 'text',
            'autoplay' => 'toggle',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $src = trim((string)($p['src'] ?? ''));
        $poster = (string)($p['poster'] ?? '');
        $caption = $this->sanitize((string)($p['caption'] ?? ''));
        $isAutoplay = !empty($p['autoplay']) && $p['autoplay'] !== 'false';

        if ($src === '') {
            return $this->renderView('theme.default.block.custom.video', [
                'videoMode' => 'empty',
            ]);
        }

        if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([a-zA-Z0-9_-]+)/', $src, $matches)) {
            $youtubeId = $matches[1];
            $autoParam = $isAutoplay ? '?autoplay=1&mute=1' : '';
            return $this->renderView('theme.default.block.custom.video', [
                'videoMode' => 'iframe',
                'iframeSrc' => "https://www.youtube-nocookie.com/embed/{$youtubeId}{$autoParam}",
                'caption' => $caption,
            ]);
        }

        if (preg_match('/vimeo\.com\/(?:video\/)?([0-9]+)/', $src, $matches)) {
            $vimeoId = $matches[1];
            return $this->renderView('theme.default.block.custom.video', [
                'videoMode' => 'iframe',
                'iframeSrc' => "https://player.vimeo.com/video/{$vimeoId}",
                'caption' => $caption,
            ]);
        }

        $safePoster = $poster !== '' ? $this->sanitizeUrl($poster) : '';

        return $this->renderView('theme.default.block.custom.video', [
            'videoMode' => 'native',
            'safeSrc' => $this->sanitizeUrl($src),
            'posterAttr' => $safePoster !== '' ? " poster='{$safePoster}'" : '',
            'autoAttr' => $isAutoplay ? ' autoplay muted loop playsinline' : '',
            'caption' => $caption,
        ]);
    }
}
