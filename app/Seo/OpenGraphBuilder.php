<?php

declare(strict_types=1);

namespace App\Seo;

final class OpenGraphBuilder
{
    public function buildTags(array $data, string $siteName = 'Forum Framework'): array
    {
        $title = (string)($data['title'] ?? $siteName);
        $description = (string)($data['description'] ?? '');
        $url = (string)($data['url'] ?? '');
        $type = (string)($data['type'] ?? 'website');
        $image = (string)($data['image'] ?? '');

        $tags = [
            'og:site_name' => $siteName,
            'og:type' => $type,
            'og:title' => $title,
            'og:description' => $description,
            'og:url' => $url,
            'twitter:card' => 'summary_large_image',
            'twitter:title' => $title,
            'twitter:description' => $description,
        ];

        if ($image === '' && !empty($data['thread_id']) && function_exists('route')) {
            $image = route('og.thread', ['id' => (int)$data['thread_id']]);
        }

        if ($image !== '') {
            $tags['og:image'] = $image;
            $tags['twitter:image'] = $image;
        }

        return $tags;
    }

    public function toHtml(array $tags): string
    {
        $html = [];
        foreach ($tags as $property => $content) {
            if ($content === '') {
                continue;
            }
            $escapedContent = sanitize($content);
            $attribute = str_starts_with($property, 'twitter:') ? 'name' : 'property';
            $html[] = sprintf('<meta %s="%s" content="%s">', $attribute, sanitize($property), $escapedContent);
        }

        return implode(PHP_EOL, $html);
    }
}
