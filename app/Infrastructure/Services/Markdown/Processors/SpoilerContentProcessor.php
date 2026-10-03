<?php

declare(strict_types=1);

namespace App\Infrastructure\Services\Markdown\Processors;

use App\Application\DTOs\RichContentContext;
use App\Plugins\SpoilerPlugin\Services\SpoilerParser;
use App\Security\XssFilter;

final class SpoilerContentProcessor
{
    private ?SpoilerParser $spoilerParser = null;

    public function __construct(?SpoilerParser $spoilerParser = null)
    {
        if ($spoilerParser !== null) {
            $this->spoilerParser = $spoilerParser;
        } elseif (class_exists(SpoilerParser::class)) {
            $this->spoilerParser = new SpoilerParser();
        }
    }

    public function process(string $content, ?RichContentContext $context = null): string
    {
        if ($content === '') {
            return '';
        }

        $content = (string)preg_replace('/\[u\]([\s\S]*?)\[\/u\]/i', '<u class="underline underline-offset-2">$1</u>', $content);

        if ($context !== null && !$context->allowSpoilers) {
            return (string)preg_replace('/\[spoiler(?:\s+[^\]]+)?\]([\s\S]*?)\[\/spoiler\]/i', '<span class="spoiler-stripped opacity-50">[spoiler]</span>', $content);
        }

        if ($this->spoilerParser !== null) {
            $viewerId = $context?->viewerUserId;
            $extra = $context?->extra ?? [];
            return $this->spoilerParser->parse($content, $viewerId, $extra);
        }

        return $this->fallbackParseSpoilers($content);
    }

    private function fallbackParseSpoilers(string $content): string
    {
        $iterations = 0;
        while ($iterations < 5 && preg_match('/\[spoiler(?:\s+([^\]]+))?\]([\s\S]*?)\[\/spoiler\]/i', $content)) {
            $content = (string)preg_replace_callback(
                '/\[spoiler(?:\s+([^\]]+))?\]([\s\S]*?)\[\/spoiler\]/i',
                function (array $matches): string {
                    $attrStr = $matches[1] ?? '';
                    $inner = $matches[2];
                    $isBlur = preg_match('/type=[\'"]?blur[\'"]?/i', $attrStr) === 1;
                    $title = '';
                    if (preg_match('/title=[\'"]([^\'"]+)[\'"]/i', $attrStr, $titleMatches)) {
                        $title = $titleMatches[1];
                    }

                    if ($isBlur) {
                        return '<span class="spoiler-widget spoiler-widget--blur" data-spoiler="blur" tabindex="0" role="button" aria-expanded="false">'
                            . '<span class="spoiler-widget__blur-content">' . $inner . '</span>'
                            . '<span class="spoiler-widget__blur-badge"><i class="fa-solid fa-eye mr-1"></i>' . XssFilter::escape((string)__('plugins.spoiler.type_blur')) . '</span>'
                            . '</span>';
                    }

                    $safeTitle = XssFilter::escape($title !== '' ? $title : (string)__('plugins.spoiler.default_title'));
                    return '<details class="spoiler-widget spoiler-widget--collapse my-3 rounded-xl border border-white/10 bg-surface-elevated overflow-hidden" data-spoiler="collapse">'
                        . '<summary class="spoiler-widget__summary p-3 cursor-pointer select-none flex items-center justify-between font-semibold text-xs text-primary">'
                        . '<span class="flex items-center gap-2"><i class="fa-solid fa-eye-slash"></i><span>' . $safeTitle . '</span></span>'
                        . '<i class="fa-solid fa-chevron-down text-xs opacity-60"></i>'
                        . '</summary>'
                        . '<div class="spoiler-widget__body p-3.5 border-t border-white/5 text-sm text-foreground/90 leading-relaxed">' . $inner . '</div>'
                        . '</details>';
                },
                $content
            );
            $iterations++;
        }

        return $content;
    }
}
