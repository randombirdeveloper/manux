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
            return "<div class='border-2 border-dashed border-border rounded-xl p-8 text-center text-text-muted mb-4 bg-surface/50'>"
                . "<i class='fa-solid fa-play text-3xl mb-2 block text-primary/60'></i>"
                . "<span class='text-xs'>Video URL giriniz</span>"
                . "</div>";
        }

        $captionHtml = $caption !== ''
            ? "<p class='text-xs text-text-muted text-center mt-2'>{$caption}</p>"
            : '';

        if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([a-zA-Z0-9_-]+)/', $src, $matches)) {
            $youtubeId = $matches[1];
            $autoParam = $isAutoplay ? '?autoplay=1&mute=1' : '';
            return "<div class='mb-4'><div class='aspect-video w-full rounded-xl overflow-hidden shadow-sm bg-black'>"
                . "<iframe src='https://www.youtube-nocookie.com/embed/{$youtubeId}{$autoParam}' class='w-full h-full border-0' allowfullscreen loading='lazy'></iframe>"
                . "</div>{$captionHtml}</div>";
        }

        if (preg_match('/vimeo\.com\/(?:video\/)?([0-9]+)/', $src, $matches)) {
            $vimeoId = $matches[1];
            return "<div class='mb-4'><div class='aspect-video w-full rounded-xl overflow-hidden shadow-sm bg-black'>"
                . "<iframe src='https://player.vimeo.com/video/{$vimeoId}' class='w-full h-full border-0' allowfullscreen loading='lazy'></iframe>"
                . "</div>{$captionHtml}</div>";
        }

        $safeSrc = $this->sanitize($src);
        $posterAttr = $poster !== '' ? " poster='{$this->sanitize($poster)}'" : '';
        $autoAttr = $isAutoplay ? ' autoplay muted loop playsinline' : '';

        return "<div class='mb-4'><div class='aspect-video w-full rounded-xl overflow-hidden shadow-sm bg-black'>"
            . "<video src='{$safeSrc}' controls{$posterAttr}{$autoAttr} class='w-full h-full object-contain'></video>"
            . "</div>{$captionHtml}</div>";
    }
}
