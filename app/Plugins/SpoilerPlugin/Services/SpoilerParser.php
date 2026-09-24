<?php

declare(strict_types=1);

namespace App\Plugins\SpoilerPlugin\Services;

use App\Plugins\Ports\MediaCatalogPort;
use App\Plugins\Ports\UserProgressPort;
use App\Security\XssFilter;

final class SpoilerParser
{
    public function __construct(
        private readonly ?UserProgressPort $userProgressPort = null,
        private readonly ?MediaCatalogPort $mediaCatalogPort = null
    ) {
    }

    public function parse(string $content, ?int $viewerUserId = null, array $context = []): string
    {
        if ($content === '') {
            return '';
        }

        $parsed = $this->parseBbCodeSpoilers($content, $viewerUserId, $context);
        return $this->parseHtmlSpoilers($parsed);
    }

    public function parseBbCodeSpoilers(string $content, ?int $viewerUserId = null, array $context = []): string
    {
        $codePlaceholders = [];
        $content = (string)preg_replace_callback('/<pre\b[^>]*>[\s\S]*?<\/pre>/i', function (array $matches) use (&$codePlaceholders): string {
            $key = '##SPOILER_PRE_' . count($codePlaceholders) . '##';
            $codePlaceholders[$key] = $matches[0];
            return $key;
        }, $content);

        $content = (string)preg_replace_callback('/<code\b[^>]*>[\s\S]*?<\/code>/i', function (array $matches) use (&$codePlaceholders): string {
            $key = '##SPOILER_CODE_' . count($codePlaceholders) . '##';
            $codePlaceholders[$key] = $matches[0];
            return $key;
        }, $content);

        $iterations = 0;
        while ($iterations < 5 && preg_match('/\[spoiler(?:\s+([^\]]+))?\]([\s\S]*?)\[\/spoiler\]/i', $content)) {
            $content = (string)preg_replace_callback(
                '/\[spoiler(?:\s+([^\]]+))?\]([\s\S]*?)\[\/spoiler\]/i',
                function (array $matches) use ($viewerUserId): string {
                    $attrStr = $matches[1] ?? '';
                    $innerContent = $matches[2];
                    $attrs = $this->parseAttributes($attrStr);
                    $type = strtolower($attrs['type'] ?? 'collapse');
                    $title = $attrs['title'] ?? '';
                    $mediaId = isset($attrs['media']) ? (int)$attrs['media'] : (isset($attrs['media_id']) ? (int)$attrs['media_id'] : null);
                    $episode = isset($attrs['episode']) ? (float)$attrs['episode'] : null;
                    $chapter = isset($attrs['chapter']) ? (float)$attrs['chapter'] : null;

                    $isTiered = ($mediaId !== null && ($episode !== null || $chapter !== null));
                    if ($isTiered) {
                        $canAccess = $this->canViewerAccessTieredSpoiler($viewerUserId, $mediaId, $episode, $chapter);
                        if (!$canAccess) {
                            return $this->renderGuardedWidget($attrs, $title);
                        }
                    }

                    if ($type === 'blur') {
                        return $this->renderBlurWidget($innerContent, $attrs);
                    }

                    return $this->renderCollapseWidget($innerContent, $title, $attrs);
                },
                $content
            );
            $iterations++;
        }

        foreach ($codePlaceholders as $key => $rawCode) {
            $content = str_replace($key, $rawCode, $content);
        }

        return $content;
    }

    public function parseHtmlSpoilers(string $content): string
    {
        return $content;
    }

    public function renderCollapseWidget(string $body, string $title = '', array $attrs = []): string
    {
        $safeTitle = XssFilter::escape($title !== '' ? $title : (string)__('plugins.spoiler.default_title'));
        $bodyHtml = $body;

        $badgeHtml = '';
        if (isset($attrs['episode'])) {
            $badgeText = XssFilter::escape((string)__('plugins.spoiler.episode_badge', ['ep' => (string)$attrs['episode']]));
            $badgeHtml .= '<span class="spoiler-widget__badge spoiler-widget__badge--tiered">' . $badgeText . '</span>';
        } elseif (isset($attrs['chapter'])) {
            $badgeText = XssFilter::escape((string)__('plugins.spoiler.chapter_badge', ['ch' => (string)$attrs['chapter']]));
            $badgeHtml .= '<span class="spoiler-widget__badge spoiler-widget__badge--tiered">' . $badgeText . '</span>';
        } else {
            $badgeHtml .= '<span class="spoiler-widget__badge">' . XssFilter::escape((string)__('plugins.spoiler.type_collapse')) . '</span>';
        }

        return '<details class="spoiler-widget spoiler-widget--collapse" data-spoiler="collapse">'
            . '<summary class="spoiler-widget__summary">'
            . '<span class="spoiler-widget__icon-wrap"><i class="fa-solid fa-eye-slash spoiler-widget__icon"></i></span>'
            . '<span class="spoiler-widget__title">' . $safeTitle . '</span>'
            . $badgeHtml
            . '<i class="fa-solid fa-chevron-down spoiler-widget__arrow"></i>'
            . '</summary>'
            . '<div class="spoiler-widget__body">'
            . $bodyHtml
            . '</div>'
            . '</details>';
    }

    public function renderBlurWidget(string $body, array $attrs = []): string
    {
        $hint = XssFilter::escape((string)__('plugins.spoiler.reveal_hint'));
        $badgeText = XssFilter::escape((string)__('plugins.spoiler.type_blur'));

        return '<span class="spoiler-widget spoiler-widget--blur" data-spoiler="blur" tabindex="0" role="button" aria-expanded="false" title="' . $hint . '">'
            . '<span class="spoiler-widget__blur-content">' . $body . '</span>'
            . '<span class="spoiler-widget__blur-badge"><i class="fa-solid fa-eye mr-1"></i>' . $badgeText . '</span>'
            . '</span>';
    }

    public function renderGuardedWidget(array $attrs, string $title = ''): string
    {
        $safeTitle = XssFilter::escape($title !== '' ? $title : (string)__('plugins.spoiler.guarded_title'));
        $thresholdText = '';
        if (isset($attrs['episode'])) {
            $thresholdText = (string)__('plugins.spoiler.requires_episode', ['ep' => (string)$attrs['episode']]);
        } elseif (isset($attrs['chapter'])) {
            $thresholdText = (string)__('plugins.spoiler.requires_chapter', ['ch' => (string)$attrs['chapter']]);
        }
        $safeThreshold = XssFilter::escape($thresholdText);
        $revealPrompt = XssFilter::escape((string)__('plugins.spoiler.reveal_anyway'));

        return '<div class="spoiler-widget spoiler-widget--guarded card p-3.5 my-3 border border-amber-500/30 bg-amber-500/5 rounded-xl" data-spoiler="guarded">'
            . '<div class="flex items-center justify-between gap-3">'
            . '<div class="flex items-center gap-2.5 text-amber-400 font-medium text-xs">'
            . '<i class="fa-solid fa-shield-halved text-sm"></i>'
            . '<span>' . $safeTitle . '</span>'
            . '<span class="text-xs px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 font-semibold">' . $safeThreshold . '</span>'
            . '</div>'
            . '<button type="button" class="spoiler-widget__reveal-btn text-xs font-medium text-primary hover:underline" data-action="reveal-spoiler">' . $revealPrompt . '</button>'
            . '</div>'
            . '</div>';
    }

    public function renderMaskedPlaceholder(): string
    {
        $label = XssFilter::escape((string)__('plugins.spoiler.masked_placeholder'));
        return '<span class="spoiler-widget spoiler-widget--masked">' . $label . '</span>';
    }

    public function stripSpoilers(string $content): string
    {
        $codePlaceholders = [];
        $content = (string)preg_replace_callback('/<pre\b[^>]*>[\s\S]*?<\/pre>/i', function (array $matches) use (&$codePlaceholders): string {
            $key = '##SPOILER_PRE_' . count($codePlaceholders) . '##';
            $codePlaceholders[$key] = $matches[0];
            return $key;
        }, $content);

        $content = (string)preg_replace_callback('/<code\b[^>]*>[\s\S]*?<\/code>/i', function (array $matches) use (&$codePlaceholders): string {
            $key = '##SPOILER_CODE_' . count($codePlaceholders) . '##';
            $codePlaceholders[$key] = $matches[0];
            return $key;
        }, $content);

        $placeholder = $this->renderMaskedPlaceholder();
        $content = (string)preg_replace('/\[spoiler(?:\s+[^\]]+)?\]([\s\S]*?)\[\/spoiler\]/i', $placeholder, $content);

        foreach ($codePlaceholders as $key => $rawCode) {
            $content = str_replace($key, $rawCode, $content);
        }

        return $content;
    }

    private function canViewerAccessTieredSpoiler(?int $viewerUserId, int $mediaId, ?float $episode, ?float $chapter): bool
    {
        if ($viewerUserId === null || $viewerUserId <= 0) {
            return false;
        }

        if ($this->userProgressPort === null) {
            return false;
        }

        if ($episode !== null) {
            return $this->userProgressPort->isUserAtOrBeyondEpisode($viewerUserId, $mediaId, $episode);
        }

        if ($chapter !== null) {
            return $this->userProgressPort->isUserAtOrBeyondChapter($viewerUserId, $mediaId, $chapter);
        }

        return false;
    }

    private function parseAttributes(string $attrStr): array
    {
        $params = [];
        if (trim($attrStr) === '') {
            return $params;
        }

        $decodedAttr = html_entity_decode($attrStr, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        if (preg_match_all('/([a-zA-Z0-9_-]+)=(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/', $decodedAttr, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $key = strtolower($match[1]);
                $val = ($match[2] ?? '') !== '' ? $match[2] : (($match[3] ?? '') !== '' ? $match[3] : ($match[4] ?? ''));
                $params[$key] = $val;
            }
        }

        if (preg_match('/^type=(blur|collapse)$/i', trim($decodedAttr), $singleMatch)) {
            $params['type'] = strtolower($singleMatch[1]);
        }

        return $params;
    }
}
