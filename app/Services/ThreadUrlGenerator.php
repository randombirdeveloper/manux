<?php

declare(strict_types=1);

namespace App\Services;

final class ThreadUrlGenerator
{
    public static function url(
        object|array|int|string $thread,
        array $queryParams = [],
        ?string $anchor = null,
        ?string $locale = null
    ): string {
        $id = 0;
        $slug = '';
        $title = '';

        if (is_int($thread) || (is_string($thread) && ctype_digit($thread))) {
            $id = (int)$thread;
            $slug = (string)$id;
        } elseif (is_object($thread)) {
            $id = (int)($thread->id ?? 0);
            $slug = (string)($thread->slug ?? '');
            $title = localized_value((string)($thread->title ?? ''), $locale);
        } elseif (is_array($thread)) {
            $id = (int)($thread['id'] ?? 0);
            $slug = (string)($thread['slug'] ?? '');
            $title = localized_value((string)($thread['title'] ?? ''), $locale);
        }

        if ($id <= 0) {
            return '#';
        }

        $needsRegeneration = false;
        if ($slug === '') {
            $needsRegeneration = true;
        } elseif (preg_match('/-(\d+)$/', $slug, $matches)) {
            $slugId = (int)$matches[1];
            if ($slugId !== $id) {
                $needsRegeneration = true;
            }
        } else {
            if ($slug !== (string)$id) {
                $needsRegeneration = true;
            } elseif ($title !== '') {
                $needsRegeneration = true;
            }
        }

        if ($needsRegeneration) {
            if ($title !== '') {
                $slug = ThreadSlugService::generate($title, $id);
            } else {
                $slug = (string)$id;
            }
        }

        $url = function_exists('route')
            ? route('threads.show', ['slug' => $slug, 'id' => (string)$id], $locale)
            : "/threads/{$slug}";

        if (!empty($queryParams)) {
            $separator = str_contains($url, '?') ? '&' : '?';
            $url .= $separator . http_build_query($queryParams);
        }

        if ($anchor !== null && trim($anchor) !== '') {
            $cleanAnchor = ltrim(trim($anchor), '#');
            $url .= '#' . $cleanAnchor;
        }

        return $url;
    }

    public static function path(object|array|int $thread, ?string $locale = null): string
    {
        $url = self::url($thread, [], null, $locale);
        $path = (string)parse_url($url, PHP_URL_PATH);
        return $path !== '' ? $path : '/';
    }
}
