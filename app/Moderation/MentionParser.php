<?php

declare(strict_types=1);

namespace App\Moderation;

final class MentionParser
{
    /**
     * Parse @username tags from content text
     *
     * @return string[] Array of unique usernames mentioned
     */
    public function parse(string $content): array
    {
        $matches = [];
        preg_match_all('/@([a-zA-Z0-9_\-]+)/', $content, $matches);

        if (empty($matches[1])) {
            return [];
        }

        return array_values(array_unique($matches[1]));
    }

    /**
     * Format content by turning @username into HTML profile links
     */
    public function renderLinks(string $content, string $baseUrl = '/users/'): string
    {
        return preg_replace_callback('/@([a-zA-Z0-9_\-]+)/', function (array $match) use ($baseUrl) {
            $username = htmlspecialchars($match[1], ENT_QUOTES, 'UTF-8');
            $url = rtrim($baseUrl, '/') . '/' . urlencode($username);
            return sprintf('<a href="%s" class="mention-link">@%s</a>', $url, $username);
        }, $content) ?? $content;
    }
}
