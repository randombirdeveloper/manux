<?php

declare(strict_types=1);

namespace App\Plugins\AnimeEmotesPlugin\Services;

use App\Security\XssFilter;

final class EmoteParser
{
    private EmoteCatalogService $catalogService;

    public function __construct(EmoteCatalogService $catalogService)
    {
        $this->catalogService = $catalogService;
    }

    public function parse(string $content, string $tenantId = 'default'): string
    {
        if ($content === '') {
            return '';
        }

        $container = \App\Core\Container::getInstance();
        $hasRuntime = $container !== null && (
            $container->has(\Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface::class)
            || $container->has(\Framework\Contracts\Extension\ExtensionRuntimeInterface::class)
            || $container->has(\Framework\Contracts\Extension\CompiledRuntimeSnapshot::class)
        );
        if ($hasRuntime && !extension_active('anime_emotes')) {
            return $content;
        }
        if (!$hasRuntime && !\App\Plugins\AnimeEmotesPlugin\AnimeEmotesPlugin::isAttached()) {
            return $content;
        }

        $pattern = $this->catalogService->buildRegexPattern($tenantId);
        if ($pattern === null) {
            return $content;
        }

        return (string)preg_replace_callback(
            $pattern,
            function (array $matches) use ($tenantId): string {
                $matchedCode = ':' . $matches[1] . ':';
                $emote = $this->catalogService->findByCode($tenantId, $matchedCode);

                if ($emote === null) {
                    return $matchedCode;
                }

                return $this->renderEmoteHtml($emote);
            },
            $content
        );
    }

    public function stripShortcodes(string $content, string $tenantId = 'default'): string
    {
        $pattern = $this->catalogService->buildRegexPattern($tenantId);
        if ($pattern === null) {
            return $content;
        }

        return (string)preg_replace($pattern, '', $content);
    }

    public function renderEmoteHtml(array $emote): string
    {
        $type = (string)($emote['type'] ?? 'emoji');
        $rawUrl = (string)($emote['url'] ?? '');
        $url = $this->sanitizeUrl($rawUrl);
        $code = htmlspecialchars((string)($emote['code'] ?? ''), ENT_QUOTES, 'UTF-8');
        $name = htmlspecialchars((string)($emote['name'] ?? ''), ENT_QUOTES, 'UTF-8');
        $width = (int)($emote['width'] ?? 32);
        $height = (int)($emote['height'] ?? 32);

        if ($type === 'gif') {
            return sprintf(
                '<span class="anime-gif-container" data-anime-code="%s"><img src="%s" alt="%s" title="%s" class="anime-emote anime-emote--gif" loading="lazy" decoding="async" /><span class="anime-gif-badge">GIF</span></span>',
                $code,
                $url,
                $code,
                $name
            );
        }

        if ($type === 'sticker') {
            return sprintf(
                '<img src="%s" alt="%s" title="%s" class="anime-emote anime-emote--sticker" width="%d" height="%d" loading="lazy" decoding="async" data-anime-code="%s" />',
                $url,
                $code,
                $name,
                $width > 0 ? $width : 64,
                $height > 0 ? $height : 64,
                $code
            );
        }

        return sprintf(
            '<img src="%s" alt="%s" title="%s" class="anime-emote anime-emote--inline" width="%d" height="%d" loading="lazy" decoding="async" data-anime-code="%s" />',
            $url,
            $code,
            $name,
            $width > 0 ? $width : 32,
            $height > 0 ? $height : 32,
            $code
        );
    }

    private function sanitizeUrl(string $url): string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return '';
        }

        if (str_starts_with($trimmed, '/') || str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return htmlspecialchars($trimmed, ENT_QUOTES, 'UTF-8');
        }

        return '';
    }
}
