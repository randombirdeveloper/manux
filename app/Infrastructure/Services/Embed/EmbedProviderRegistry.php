<?php

declare(strict_types=1);

namespace App\Infrastructure\Services\Embed;

use App\Application\Contracts\EmbedProviderRegistryInterface;
use App\Application\DTOs\EmbedDescriptor;
use App\Application\DTOs\RichContentContext;
use App\Security\XssFilter;

final class EmbedProviderRegistry implements EmbedProviderRegistryInterface
{
    private const array SUPPORTED_PROVIDERS = ['youtube', 'vimeo', 'twitch'];

    public function resolve(string $urlOrMarkdown): ?EmbedDescriptor
    {
        $trimmed = trim($urlOrMarkdown);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^\[\[embed\s+([^\]]+)\]\]$/i', $trimmed, $matches)) {
            return $this->parseEmbedSyntax($matches[1]);
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL) !== false) {
            return $this->parseUrl($trimmed);
        }

        return null;
    }

    public function parseUrl(string $url): ?EmbedDescriptor
    {
        $trimmed = trim($url);
        if ($trimmed === '' || filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($trimmed);
        if ($parts === false || !isset($parts['host'])) {
            return null;
        }

        $host = strtolower((string)$parts['host']);
        $path = (string)($parts['path'] ?? '');
        $query = (string)($parts['query'] ?? '');

        if ($this->isYouTubeHost($host)) {
            return $this->extractYouTubeDescriptor($host, $path, $query, $trimmed);
        }
        if ($this->isVimeoHost($host)) {
            return $this->extractVimeoDescriptor($path, $trimmed);
        }
        if ($this->isTwitchHost($host)) {
            return $this->extractTwitchDescriptor($host, $path, $trimmed);
        }

        return null;
    }

    public function renderEmbed(EmbedDescriptor $descriptor, ?RichContentContext $context = null): string
    {
        if (!$descriptor->isValid || !in_array($descriptor->provider, self::SUPPORTED_PROVIDERS, true)) {
            return $this->renderUnavailableCard($descriptor);
        }

        return match ($descriptor->provider) {
            'youtube' => $this->renderYouTubePlayer($descriptor),
            'vimeo' => $this->renderVimeoPlayer($descriptor),
            default => $this->renderTwitchPlayer($descriptor),
        };
    }

    public function isSupportedProvider(string $provider): bool
    {
        return in_array(strtolower(trim($provider)), self::SUPPORTED_PROVIDERS, true);
    }

    public function getSupportedProviders(): array
    {
        return self::SUPPORTED_PROVIDERS;
    }

    private function parseEmbedSyntax(string $attributeString): ?EmbedDescriptor
    {
        $attributes = [];
        if (preg_match_all('/([a-zA-Z0-9_-]+)=(?:"([^"]*)"|\'([^\']*)\'|([^\s]+))/', $attributeString, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $key = strtolower($match[1]);
                $val = ($match[2] ?? '') !== '' ? $match[2] : (($match[3] ?? '') !== '' ? $match[3] : ($match[4] ?? ''));
                $attributes[$key] = $val;
            }
        }

        $provider = strtolower(trim((string)($attributes['provider'] ?? '')));
        $id = trim((string)($attributes['id'] ?? ''));
        $kind = strtolower(trim((string)($attributes['kind'] ?? 'video')));
        $title = trim((string)($attributes['title'] ?? ''));

        if ($provider === '' || $id === '' || !in_array($provider, self::SUPPORTED_PROVIDERS, true) || !preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $id)) {
            return null;
        }

        return new EmbedDescriptor(
            provider: $provider,
            id: $id,
            kind: $kind !== '' ? $kind : 'video',
            title: $title,
            isValid: true
        );
    }

    private function isYouTubeHost(string $host): bool
    {
        return $host === 'youtube.com' || $host === 'www.youtube.com' || $host === 'm.youtube.com' || $host === 'youtu.be' || $host === 'youtube-nocookie.com' || $host === 'www.youtube-nocookie.com';
    }

    private function isVimeoHost(string $host): bool
    {
        return $host === 'vimeo.com' || $host === 'www.vimeo.com' || $host === 'player.vimeo.com';
    }

    private function isTwitchHost(string $host): bool
    {
        return $host === 'twitch.tv' || $host === 'www.twitch.tv' || $host === 'clips.twitch.tv' || $host === 'player.twitch.tv';
    }

    private function extractYouTubeDescriptor(string $host, string $path, string $query, string $rawUrl): ?EmbedDescriptor
    {
        $videoId = null;
        $trimmedPath = trim($path, '/');

        if ($host === 'youtu.be') {
            $videoId = $trimmedPath;
        } elseif (preg_match('/^(?:embed|v|shorts|live)\/([a-zA-Z0-9_-]+)/', $trimmedPath, $matches)) {
            $videoId = $matches[1];
        } elseif ($query !== '') {
            parse_str($query, $queryParams);
            if (!empty($queryParams['v']) && is_string($queryParams['v'])) {
                $videoId = $queryParams['v'];
            }
        }

        if ($videoId === null || !preg_match('/^[a-zA-Z0-9_-]{6,15}$/', $videoId)) {
            return null;
        }

        return new EmbedDescriptor(
            provider: 'youtube',
            id: $videoId,
            kind: 'video',
            title: 'YouTube Video',
            url: $rawUrl
        );
    }

    private function extractVimeoDescriptor(string $path, string $rawUrl): ?EmbedDescriptor
    {
        $trimmedPath = trim($path, '/');
        if (preg_match('/^(?:video\/)?([0-9]{6,12})$/', $trimmedPath, $matches)) {
            return new EmbedDescriptor(
                provider: 'vimeo',
                id: $matches[1],
                kind: 'video',
                title: 'Vimeo Video',
                url: $rawUrl
            );
        }

        return null;
    }

    private function extractTwitchDescriptor(string $host, string $path, string $rawUrl): ?EmbedDescriptor
    {
        $trimmedPath = trim($path, '/');
        if ($host === 'clips.twitch.tv') {
            if ($trimmedPath !== '' && preg_match('/^[a-zA-Z0-9_-]+$/', $trimmedPath)) {
                return new EmbedDescriptor(provider: 'twitch', id: $trimmedPath, kind: 'clip', title: 'Twitch Clip', url: $rawUrl);
            }
            return null;
        }

        if (preg_match('/^videos\/([0-9]+)$/', $trimmedPath, $matches)) {
            return new EmbedDescriptor(provider: 'twitch', id: $matches[1], kind: 'video', title: 'Twitch Video', url: $rawUrl);
        }

        if (preg_match('/^([a-zA-Z0-9_]+)\/clip\/([a-zA-Z0-9_-]+)$/', $trimmedPath, $matches)) {
            return new EmbedDescriptor(provider: 'twitch', id: $matches[2], kind: 'clip', title: 'Twitch Clip', url: $rawUrl);
        }

        if (preg_match('/^[a-zA-Z0-9_]{3,32}$/', $trimmedPath)) {
            return new EmbedDescriptor(provider: 'twitch', id: $trimmedPath, kind: 'channel', title: 'Twitch Channel', url: $rawUrl);
        }

        return null;
    }

    private function renderYouTubePlayer(EmbedDescriptor $descriptor): string
    {
        $id = XssFilter::escape($descriptor->id);
        $title = XssFilter::escape($descriptor->title !== '' ? $descriptor->title : (string)__('plugins.rich_editor.youtube_video'));
        $embedSrc = 'https://www.youtube-nocookie.com/embed/' . $id . '?autoplay=1&rel=0';
        $fallbackUrl = 'https://www.youtube.com/watch?v=' . $id;
        $thumbUrl = 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg';
        $playLabel = XssFilter::escape((string)__('plugins.rich_editor.play_video'));
        $externalLabel = XssFilter::escape((string)__('plugins.rich_editor.watch_on_youtube'));

        return '<div class="rich-embed rich-embed--youtube aspect-video rounded-2xl overflow-hidden my-4 bg-black/40 border border-white/10 shadow-lg relative group" data-embed-provider="youtube" data-embed-id="' . $id . '" data-embed-src="' . $embedSrc . '">'
            . '<img src="' . $thumbUrl . '" alt="' . $title . '" loading="lazy" class="w-full h-full object-cover opacity-80 group-hover:opacity-95 transition-opacity">'
            . '<button type="button" class="absolute inset-0 m-auto w-16 h-12 bg-primary/90 text-white rounded-2xl flex items-center justify-center hover:bg-primary shadow-2xl transition-all scale-100 group-hover:scale-110" aria-label="' . $playLabel . '" data-action="load-embed">'
            . '<i class="fa-solid fa-play text-lg ml-0.5" aria-hidden="true"></i>'
            . '</button>'
            . '<div class="absolute bottom-0 inset-x-0 p-3 bg-gradient-to-t from-black/80 to-transparent flex items-center justify-between text-xs text-white/80">'
            . '<span class="font-medium truncate max-w-[70%]"><i class="fa-brands fa-youtube text-red-500 mr-1.5" aria-hidden="true"></i>' . $title . '</span>'
            . '<a href="' . $fallbackUrl . '" target="_blank" rel="noopener noreferrer" class="hover:text-white underline text-[11px]">' . $externalLabel . '</a>'
            . '</div></div>';
    }

    private function renderVimeoPlayer(EmbedDescriptor $descriptor): string
    {
        $id = XssFilter::escape($descriptor->id);
        $title = XssFilter::escape($descriptor->title !== '' ? $descriptor->title : (string)__('plugins.rich_editor.vimeo_video'));
        $embedSrc = 'https://player.vimeo.com/video/' . $id . '?autoplay=1&dnt=1';
        $fallbackUrl = 'https://vimeo.com/' . $id;
        $playLabel = XssFilter::escape((string)__('plugins.rich_editor.play_video'));
        $externalLabel = XssFilter::escape((string)__('plugins.rich_editor.watch_on_vimeo'));

        return '<div class="rich-embed rich-embed--vimeo aspect-video rounded-2xl overflow-hidden my-4 bg-black/40 border border-white/10 shadow-lg relative group" data-embed-provider="vimeo" data-embed-id="' . $id . '" data-embed-src="' . $embedSrc . '">'
            . '<div class="w-full h-full flex items-center justify-center bg-slate-900/80">'
            . '<button type="button" class="w-16 h-12 bg-blue-600/90 text-white rounded-2xl flex items-center justify-center hover:bg-blue-600 shadow-2xl transition-all scale-100 group-hover:scale-110" aria-label="' . $playLabel . '" data-action="load-embed">'
            . '<i class="fa-solid fa-play text-lg ml-0.5" aria-hidden="true"></i>'
            . '</button></div>'
            . '<div class="absolute bottom-0 inset-x-0 p-3 bg-gradient-to-t from-black/80 to-transparent flex items-center justify-between text-xs text-white/80">'
            . '<span class="font-medium truncate max-w-[70%]"><i class="fa-brands fa-vimeo-v text-blue-400 mr-1.5" aria-hidden="true"></i>' . $title . '</span>'
            . '<a href="' . $fallbackUrl . '" target="_blank" rel="noopener noreferrer" class="hover:text-white underline text-[11px]">' . $externalLabel . '</a>'
            . '</div></div>';
    }

    private function renderTwitchPlayer(EmbedDescriptor $descriptor): string
    {
        $id = XssFilter::escape($descriptor->id);
        $kind = XssFilter::escape($descriptor->kind);
        $title = XssFilter::escape($descriptor->title !== '' ? $descriptor->title : (string)__('plugins.rich_editor.twitch_stream'));
        $rawHost = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
        $host = parse_url(str_contains($rawHost, '://') ? $rawHost : 'http://' . $rawHost, PHP_URL_HOST) ?: 'localhost';
        $embedSrc = match ($descriptor->kind) {
            'clip' => 'https://clips.twitch.tv/embed?clip=' . $id . '&parent=' . urlencode((string)$host) . '&autoplay=true',
            'channel' => 'https://player.twitch.tv/?channel=' . $id . '&parent=' . urlencode((string)$host) . '&autoplay=true',
            default => 'https://player.twitch.tv/?video=' . $id . '&parent=' . urlencode((string)$host) . '&autoplay=true',
        };
        $fallbackUrl = match ($descriptor->kind) {
            'clip' => 'https://clips.twitch.tv/' . $id,
            'channel' => 'https://www.twitch.tv/' . $id,
            default => 'https://www.twitch.tv/videos/' . $id,
        };
        $playLabel = XssFilter::escape((string)__('plugins.rich_editor.play_video'));
        $externalLabel = XssFilter::escape((string)__('plugins.rich_editor.watch_on_twitch'));

        return '<div class="rich-embed rich-embed--twitch aspect-video rounded-2xl overflow-hidden my-4 bg-black/40 border border-white/10 shadow-lg relative group" data-embed-provider="twitch" data-embed-id="' . $id . '" data-embed-kind="' . $kind . '" data-embed-src="' . $embedSrc . '">'
            . '<div class="w-full h-full flex items-center justify-center bg-purple-950/60">'
            . '<button type="button" class="w-16 h-12 bg-purple-600/90 text-white rounded-2xl flex items-center justify-center hover:bg-purple-600 shadow-2xl transition-all scale-100 group-hover:scale-110" aria-label="' . $playLabel . '" data-action="load-embed">'
            . '<i class="fa-solid fa-play text-lg ml-0.5" aria-hidden="true"></i>'
            . '</button></div>'
            . '<div class="absolute bottom-0 inset-x-0 p-3 bg-gradient-to-t from-black/80 to-transparent flex items-center justify-between text-xs text-white/80">'
            . '<span class="font-medium truncate max-w-[70%]"><i class="fa-brands fa-twitch text-purple-400 mr-1.5" aria-hidden="true"></i>' . $title . '</span>'
            . '<a href="' . $fallbackUrl . '" target="_blank" rel="noopener noreferrer" class="hover:text-white underline text-[11px]">' . $externalLabel . '</a>'
            . '</div></div>';
    }

    private function renderUnavailableCard(EmbedDescriptor $descriptor): string
    {
        $message = XssFilter::escape((string)__('plugins.rich_editor.embed_unavailable'));
        return '<div class="rich-embed rich-embed--unavailable card p-4 my-3 border border-red-500/20 bg-red-500/5 rounded-xl flex items-center gap-3 text-xs text-red-400">'
            . '<i class="fa-solid fa-triangle-exclamation text-base" aria-hidden="true"></i>'
            . '<span>' . $message . '</span>'
            . '</div>';
    }
}
